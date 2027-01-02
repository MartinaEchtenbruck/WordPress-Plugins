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
                data = target.read_bytes()
                self.assertEqual(data, build.package(key,'1.2.3','test').read_bytes())
                with ZipFile(target) as z:
                    folder = ('sweetchaos-stats/' if key == 'stats' else 'wanderdu-'+key+'/')
                    self.assertTrue(all(n.startswith(folder) and '..' not in n and
                                        not n.endswith(('.py','tests.md','smoke.php')) for n in z.namelist()))
                    readme = z.read(folder+'README.md').decode()
                    if key == 'seo':
                        self.assertIn(folder+'includes/editor.php', z.namelist())
                        self.assertIn(folder+'includes/abilities.php', z.namelist())
                        abilities = z.read(folder+'includes/abilities.php').decode()
                        for ability in ['get-post-seo', 'update-post-seo', 'list-posts', 'get-plugin-status']:
                            self.assertIn('wander-dude-seo/'+ability, abilities)
                        self.assertIn("'_wanderdu_seo_canonical_url'", abilities)
                        self.assertIn("'_wanderdu_seo_noindex'", abilities)
                        self.assertIn("'_wanderdu_seo_social_image_id'", abilities)
                        editor = z.read(folder+'includes/editor.php').decode()
                        self.assertIn('wanderdu_seo_canonical_url', editor)
                        self.assertIn('wanderdu_seo_noindex', editor)
                        self.assertIn('wanderdu_seo_social_image_id', editor)
                    self.assertIn(name+' 1.2.3', readme)
                    self.assertIn(build.REPO+'/tree/test/', readme)
                    entry = 'sweetchaos-stats.php' if key == 'stats' else 'wanderdu-'+key+'.php'
                    header = z.read(folder+entry).decode()
                    self.assertIn('Version: 1.2.3', header)
                    self.assertIn('Update URI: '+build.REPO+'/tree/main/plugins/'+('sweetchaos-stats' if key == 'stats' else 'wanderdu-'+key), header)
                    if key == 'stats':
                        self.assertIn(folder+'includes/abilities.php', z.namelist())
                        self.assertIn(folder+'includes/gsc.php', z.namelist())
                        abilities = z.read(folder+'includes/abilities.php').decode()
                        self.assertIn('sweetchaos-stats/get-report', abilities)
                        self.assertIn('sweetchaos-stats/get-gsc-report', abilities)
                        self.assertIn('sweetchaos-stats/sync-gsc', abilities)
                        self.assertIn('Version: 1.2.3', header)
                        self.assertIn('sweetchaos-stats-1.2.3.zip', target.name)
                subprocess.run(['sha256sum','-c',target.name+'.sha256'],cwd=tmp,check=True)

    def test_dev_package_versions(self):
        with TemporaryDirectory() as tmp, patch.object(build, 'OUT', Path(tmp)):
            for key in build.NAMES:
                version = '1.2.4-dev.17'
                target = build.package(key, version, 'develop-test')
                with ZipFile(target) as z:
                    folder = 'sweetchaos-stats/' if key == 'stats' else 'wanderdu-'+key+'/'
                    entry = 'sweetchaos-stats.php' if key == 'stats' else 'wanderdu-'+key+'.php'
                    header = z.read(folder+entry).decode()
                    self.assertIn('Version: '+version, header)
                    if key == 'stats':
                        self.assertIn('Version: '+version, header)
                self.assertTrue(Path(str(target)+'.sha256').exists())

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
                if key != 'stats':
                    git('tag',build.RELEASE_IDS[key]+'-v1.0.9')
            git('tag','wander-dude-stats-v1.0.9')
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


if __name__ == '__main__':
    main()
