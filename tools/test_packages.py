"""Offline regression checks without modifying release files or tags."""
import subprocess
from tempfile import TemporaryDirectory
from pathlib import Path
from unittest import TestCase, main
from unittest.mock import patch
from zipfile import ZipFile
import package_plugin as build


class Packages(TestCase):
    def test_zip(self):
        with TemporaryDirectory() as tmp, patch.object(build, 'OUT', Path(tmp)):
            for key, name in build.NAMES.items():
                target = build.package(key,'1.2.3','test')
                dev_target = build.package(key,'1.2.3-dev.42','test')
                self.assertTrue(dev_target.name.endswith('-1.2.3-dev.42.zip'))
                data = target.read_bytes()
                self.assertEqual(data, build.package(key,'1.2.3','test').read_bytes())
                with ZipFile(target) as z:
                    folder = ('sweetchaos-stats/' if key == 'stats' else 'wanderdu-'+key+'/')
                    self.assertTrue(all(n.startswith(folder) and '..' not in n and
                                        not n.endswith(('.py','tests.md','smoke.php')) for n in z.namelist()))
                    readme = z.read(folder+'README.md').decode()
                    if key == 'seo':
                        self.assertIn(folder+'includes/abilities.php', z.namelist())
                        abilities = z.read(folder+'includes/abilities.php').decode()
                        for ability in ['get-post-seo', 'update-post-seo', 'list-posts', 'get-plugin-status']:
                            self.assertIn('wander-dude-seo/'+ability, abilities)
                        self.assertIn("'_wanderdu_seo_canonical_url'", abilities)
                        self.assertIn("'_wanderdu_seo_noindex'", abilities)
                        self.assertIn("'_wanderdu_seo_social_image_id'", abilities)
                        self.assertIn("'social_image_id'", abilities)
                        self.assertIn('sanitize_social_image_id', abilities)
                        self.assertIn("'canonical_url'", abilities)
                        self.assertIn("__NAMESPACE__ . '\\\\sanitize_canonical_url'", abilities)
                        self.assertIn("'noindex'", abilities)
                        metadata = z.read(folder+'includes/metadata.php').decode()
                        self.assertIn('function canonical_url', metadata)
                        self.assertIn('function is_noindex', metadata)
                        self.assertIn('function is_valid_canonical_url', metadata)
                        self.assertIn('function sanitize_canonical_url', metadata)
                        self.assertIn('function sanitize_social_image_id', metadata)
                        self.assertIn('function social_image_id', metadata)
                        schema = z.read(folder+'includes/schema.php').decode()
                        self.assertIn("'mainEntityOfPage' => array(", schema)
                        self.assertIn("'url'              => $canonical", schema)
                        self.assertIn("get_author_posts_url( $author_id )", schema)
                        self.assertIn("'@id'   => home_url( '/#organization' )", schema)
                        self.assertIn("str_replace( '_', '-', $d['language'] )", schema)
                        self.assertIn("! isset( $parts['user'] )", metadata)
                        editor = z.read(folder+'includes/editor.php').decode()
                        self.assertIn('sanitize_canonical_url', editor)
                        abilities = z.read(folder+'includes/abilities.php').decode()
                        self.assertIn('Prepare and validate every supplied value before writing anything.', abilities)
                        self.assertIn('wanderdu_seo_invalid_canonical', abilities)
                        smoke = (build.ROOT / 'plugins/wanderdu-seo/tests/smoke.php').read_text()
                        for case in ['rest-canonical-sanitizer', 'rest-canonical', 'canonical', 'robots-noindex', 'ability-invalid-canonical', 'ability-update', 'ability-invalid-social-image', 'ability-forbidden', 'social-image', 'schema-article']:
                            self.assertIn("'" + case + "'", smoke)
                        plugin = z.read(folder+'wanderdu-seo.php').decode()
                        self.assertIn("'get_canonical_url'", plugin)
                        self.assertIn("'wp_robots'", plugin)
                        editor = z.read(folder+'includes/editor.php').decode()
                        self.assertIn('wanderdu_seo_canonical_url', editor)
                        self.assertIn('wanderdu_seo_noindex', editor)
                        self.assertIn('wanderdu_seo_social_image_id', editor)
                        self.assertIn('wanderdu-seo-title-count', editor)
                        self.assertIn('wanderdu-seo-description-count', editor)
                        self.assertIn('titleStatus.textContent', editor)
                        self.assertIn('descStatus.textContent', editor)
                        self.assertIn('title.value.length', editor)
                        self.assertIn('desc.value.length', editor)
                        self.assertIn('wp_enqueue_media', editor)
                        self.assertIn("$featured_image = $featured_image_id ? wp_get_attachment_image_url( $featured_image_id, 'large' ) : ''", editor)
                        self.assertIn('wp_json_encode( $featured_image,', editor)
                        self.assertIn("url?'Automatisch verwendetes Beitragsbild':'Kein Bild ausgewählt'", editor)
                        self.assertIn("'required_capabilities' => array( 'edit_posts' )", abilities)
                        self.assertIn("current_user_can( 'edit_post', $post_id )", abilities)
                        self.assertIn("'additionalProperties' => false", abilities)
                    self.assertIn(name+' 1.2.3', readme)
                    self.assertIn(build.REPO+'/tree/test/', readme)
                    entry = 'sweetchaos-stats.php' if key == 'stats' else 'wanderdu-'+key+'.php'
                    header = z.read(folder+entry).decode()
                    self.assertIn('Version: 1.2.3', header)
                    self.assertIn('Update URI: '+build.REPO+'/tree/main/plugins/'+('sweetchaos-stats' if key == 'stats' else 'wanderdu-'+key), header)
                    if key == 'stats':
                        self.assertIn(folder+'includes/abilities.php', z.namelist())
                        self.assertIn(folder+'includes/gsc.php', z.namelist())
                        stats_abilities = z.read(folder+'includes/abilities.php').decode()
                        self.assertIn('sweetchaos-stats/get-report', stats_abilities)
                        self.assertIn('sweetchaos-stats/get-gsc-report', stats_abilities)
                        self.assertIn('sweetchaos-stats/sync-gsc', stats_abilities)
                        self.assertIn('SweetChaos Stats 1.2.3', readme)
                        self.assertIn('sweetchaos-stats-1.2.3.zip', target.name)
                        stats_main = z.read(folder+'sweetchaos-stats.php').decode()
                        stats_admin = z.read(folder+'admin.php').decode()
                        stats_abilities = z.read(folder+'includes/abilities.php').decode()
                        for category in ['bot_search', 'bot_seo', 'bot_social', 'bot_other', 'suspected_bots']:
                            self.assertIn(category, stats_main)
                        self.assertIn('ON DUPLICATE KEY UPDATE', stats_main)
                        self.assertIn('CREATE TABLE', stats_main)
                        self.assertIn("'filtered'", stats_admin)
                        self.assertIn('Aufrufe ohne erkannte Bots', stats_admin)
                        self.assertIn('Redaktionelle Änderungen', stats_admin)
                        self.assertIn('Zuletzt bearbeitet', stats_admin)
                        self.assertIn('Vorperiodenvergleich erst nach vollständiger Vorlaufzeit verfügbar', stats_admin)
                        self.assertIn('Größte Zuwächse', stats_admin)
                        self.assertIn('Größte Rückgänge', stats_admin)
                        self.assertIn('sweetchaos-stats/get-report', stats_abilities)
                        self.assertIn('sweetchaos-stats/get-plugin-status', stats_abilities)
                        self.assertNotIn('wp_enqueue_script', stats_main)
                        self.assertNotIn('setcookie(', stats_main.lower())
                        self.assertFalse(any(n.endswith('.js') for n in z.namelist()))
                subprocess.run(['sha256sum','-c',target.name+'.sha256'],cwd=tmp,check=True)

    def test_tags(self):
        with TemporaryDirectory() as tmp, patch.object(build,'ROOT',Path(tmp)):
            git = build.git
            git('init','-q')
            git('config','user.name','Local test')
            git('config','user.email','local@example.org')
            git('commit','--allow-empty','-qm','base')
            self.assertEqual(build.plan('seo','1.0.1')[0],'1.0.2')
            self.assertEqual(build.plan('updater','1.0.0')[0],'1.0.0')
            for key in build.NAMES:
                git('tag',build.RELEASE_IDS[key]+'-v1.0.9')
            git('tag','sweetchaos-stats-v1.0.5')
            git('tag','wander-dude-seo-v1.0.10')
            p=Path(tmp)/'plugins/wanderdu-seo'
            p.mkdir(parents=True)
            for path in ['README.md','includes.php']:
                (p/path).write_text('test')
                git('add','.')
                git('commit','-qm','change')
                self.assertIsNone(build.plan('stats','1.0.1')[0])
                self.assertEqual(build.plan('seo','1.0.1')[0],None if path.endswith('.md') else '1.0.11')
            self.assertEqual(build.plan('seo','2.0.0')[0],'2.0.0')

    def test_updater_release_plan(self):
        with TemporaryDirectory() as tmp, patch.object(build,'ROOT',Path(tmp)):
            git = build.git
            git('init','-q')
            git('config','user.name','Local test')
            git('config','user.email','local@example.org')
            p=Path(tmp)/'plugins/wanderdu-updater'
            p.mkdir(parents=True)
            source=p/'wanderdu-updater.php'
            source.write_text('Version: 1.0.1')
            git('add','.')
            git('commit','-qm','updater 1.0.0')
            git('tag','wander-dude-updater-v1.0.0')
            source.write_text('Version: 1.0.2')
            git('add','.')
            git('commit','-qm','rename and version updater')
            self.assertEqual(build.plan('updater','1.0.2')[0],'1.0.2')


    def test_updater_stats_rename_compatibility(self):
        source = (build.ROOT / 'plugins/wanderdu-updater/wanderdu-updater.php').read_text()
        self.assertIn("'slug'=>'sweetchaos-stats', 'file'=>'sweetchaos-stats/sweetchaos-stats.php'", source)
        self.assertIn("'stats' => ['wanderdu-stats/wanderdu-stats.php']", source)
        self.assertIn("sweetchaos-stats)-v", source)
        self.assertIn("$prefix-$version.zip", source)
        self.assertIn("in_array($extra['plugin'],plugin_files($candidate),true)", source)
        self.assertIn("installed_file($key)", source)

    def test_updater_api_routes(self):
        source = (build.ROOT / 'plugins/wanderdu-updater/wanderdu-updater.php').read_text()
        self.assertIn("const API = 'https://api.github.com/repos/MartinaEchtenbruck/WordPress-Plugins';", source)
        self.assertIn("API.'/releases'.$path", source)
        self.assertIn("API.'/releases/assets/'.$item['id']", source)
        self.assertIn("API.'/releases/assets/')!==0", source)
        self.assertIn("application/octet-stream", source)
        self.assertIn("release['tag_name']", source)


if __name__ == '__main__':
    main()
