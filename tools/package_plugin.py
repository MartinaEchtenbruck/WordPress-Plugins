"""Reproducible WordPress release packages. Requires Python 3.10+ and Git."""
import argparse
import hashlib
from pathlib import Path
import re
import subprocess
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'plugins/dist'
REPO = 'https://github.com/MartinaEchtenbruck/WordPress-Plugins'
NAMES = {'seo': 'Wander Dude SEO', 'stats': 'SweetChaos Stats', 'updater': 'SweetChaos Updater'}
RELEASE_IDS = {'seo': 'wander-dude-seo', 'stats': 'sweetchaos-stats', 'updater': 'wander-dude-updater'}
EXTRA = {'seo': ['includes/editor.php', 'includes/abilities.php', 'includes/metadata.php', 'includes/schema.php', 'includes/social.php', 'CHANGELOG.md'],
         'stats': ['admin.php', 'includes/abilities.php', 'includes/gsc.php'], 'updater': []}
VERSION = r'(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)'
PACKAGE_VERSION = VERSION + r'(?:-dev\.[1-9]\d*)?'


def git(*args):
    return subprocess.check_output(['git', *args], cwd=ROOT, text=True).strip()


def number(version):
    if not re.fullmatch(VERSION, version):
        raise ValueError(f'Invalid version {version}')
    return tuple(map(int, version.split('.')))


def plan(key, floor):
    prefix = RELEASE_IDS[key] + '-v'
    legacy_prefix = f'wander-dude-{key}-v'
    tag_names = git('tag', '--list', prefix+'*').splitlines()
    if key == 'stats':
        tag_names += git('tag', '--list', legacy_prefix+'*').splitlines()
    tags = [t for t in tag_names if
            (t.startswith(prefix) and re.fullmatch(VERSION, t[len(prefix):])) or
            (key == 'stats' and t.startswith(legacy_prefix) and re.fullmatch(VERSION, t[len(legacy_prefix):]))]
    last = max(tags, key=lambda t: number(t.rsplit('-v', 1)[1]), default=None)
    if key == 'updater' and not last:
        return floor, None
    prev = last.rsplit('-v', 1)[1] if last else '1.0.1'
    if last:
        if subprocess.run(['git', 'merge-base', '--is-ancestor', last, 'HEAD'], cwd=ROOT).returncode:
            raise RuntimeError(f'{last} is not an ancestor of HEAD')
        folder = 'plugins/sweetchaos-stats' if key == 'stats' else 'plugins/wanderdu-'+key
        paths = git('diff', '--name-only', last, 'HEAD', '--', folder).splitlines()
        if not any('/tests/' not in p and Path(p).suffix != '.md' for p in paths):
            return None, last
    major, minor, patch = number(prev)
    return max(floor, f'{major}.{minor}.{patch+1}', key=number), last


def package(key, version, ref):
    if not re.fullmatch(PACKAGE_VERSION, version):
        raise ValueError(f'Invalid package version {version}')
    slug = 'sweetchaos-stats' if key == 'stats' else 'wanderdu-'+key
    entry = 'sweetchaos-stats.php' if key == 'stats' else slug+'.php'
    header = (ROOT / f'plugins/{slug}/{entry}').read_text()
    base = ROOT / 'plugins' / slug
    entry = 'sweetchaos-stats.php' if key == 'stats' else slug+'.php'
    files = [entry, 'README.md', *EXTRA[key]]
    for path in base.rglob('*'):
        if path.is_symlink():
            raise ValueError(f'Symlink rejected: {path}')
        rel = path.relative_to(base).as_posix()
        if path.is_file() and not rel.startswith('tests/') and rel not in files+['build.py','tests.md']:
            raise ValueError(f'Review package manifest for {rel}')
    OUT.mkdir(exist_ok=True, parents=True)
    target = OUT / f'{RELEASE_IDS[key]}-{version}.zip'
    entries = {}
    for rel in sorted(files):
        content = (base / rel).read_text(encoding='utf-8')
        if rel == entry:
            if f'Plugin Name: {NAMES[key]}\n' not in content:
                raise ValueError('Wrong plugin header')
            content, n = re.subn(r'(?m)^ \* Version: .+$', ' * Version: '+version, content)
            if n != 1:
                raise ValueError('Expected exactly one version header')
        if rel == 'README.md':
            content = (f'# {NAMES[key]} {version}\n\n'
                       f'[Quellstand]({REPO}/tree/{ref}/plugins/{slug}) · '
                       f'[Releases]({REPO}/releases)\n\n'+content.split('\n',1)[1].lstrip())
        entries[slug+'/'+rel] = content.encode()
    with ZipFile(target,'w') as archive:
        for name, data in entries.items():
            info = ZipInfo(name, (1980,1,1,0,0,0))
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            archive.writestr(info, data, compress_type=ZIP_DEFLATED, compresslevel=9)
    with ZipFile(target) as archive:
        if archive.testzip() or archive.namelist()!=list(entries) or any(
                archive.read(k)!=v for k,v in entries.items()):
            raise RuntimeError('Invalid ZIP')
    digest = hashlib.sha256(target.read_bytes()).hexdigest()
    Path(str(target)+'.sha256').write_text(f'{digest}  {target.name}\n')
    return target


def main(key=None):
    parser = argparse.ArgumentParser()
    if not key:
        parser.add_argument('plugin', choices=NAMES)
    parser.add_argument('--version', help='Explizite Paketversion, auch mit -dev.N-Suffix')
    parser.add_argument('--output', type=Path)
    parser.add_argument('--dev-build', type=int, help='Buildnummer für ein getrenntes Dev-Prerelease')
    args = parser.parse_args()
    key = key or args.plugin
    slug = 'sweetchaos-stats' if key == 'stats' else 'wanderdu-'+key
    entry = 'sweetchaos-stats.php' if key == 'stats' else slug+'.php'
    header = (ROOT / f'plugins/{slug}/{entry}').read_text()
    floor = re.search(r'(?m)^ \* Version: (.+)$',header).group(1)
    number(floor)
    ref = git('rev-parse','HEAD')
    version, last = plan(key, floor) if not args.version and not args.dev_build else (args.version, None)
    if args.dev_build:
        prefix = RELEASE_IDS[key] + '-v'
        legacy_prefix = f'wander-dude-{key}-v'
        tag_names = git('tag', '--list', prefix+'*').splitlines()
        if key == 'stats':
            tag_names += git('tag', '--list', legacy_prefix+'*').splitlines()
        stable_tags = [t for t in tag_names if
                       (t.startswith(prefix) and re.fullmatch(VERSION, t[len(prefix):])) or
                       (key == 'stats' and t.startswith(legacy_prefix) and re.fullmatch(VERSION, t[len(legacy_prefix):]))]
        latest = max((t.rsplit('-v', 1)[1] for t in stable_tags), key=number, default=floor)
        stable_base = max(floor, latest, key=number)
        if stable_base == latest and stable_tags:
            major, minor, patch = number(stable_base)
            stable_base = f'{major}.{minor}.{patch+1}'
        if args.dev_build < 1:
            raise ValueError('Dev build number must be positive')
        version = f'{stable_base}-dev.{args.dev_build}'
    if not version and args.output:
        print(f'{key}: unchanged since {last}')
        return
    version = version or last.split('-v')[-1]
    target = package(key, version, ref)
    print(target)
    if args.output:
        tag = f'{RELEASE_IDS[key]}-v{version}'
        base = f'{REPO}/tree/{ref}/plugins/{slug}'
        notes = OUT / (tag+'.md')
        body = (f'## {NAMES[key]} {version}\n\n'
                f'[README und Installation]({base}/README.md) · [Quellstand]({base})\n\n'
                f'Zur Erstinstallation unter **Plugins → Plugin hochladen** die Datei **{target.name}** wählen. '
                'Nach Einrichtung des Updaters werden freigegebene Folgeversionen über WordPress angeboten. '
                'Die SHA-256-Prüfsumme liegt separat bei.\n')
        if last:
            body += f'\n[Änderungen im Repository seit {last}]({REPO}/compare/{last}...{ref})\n'
        notes.write_text(body, encoding='utf-8')
        with args.output.open('a') as f:
            print(f'tag={tag}\ntitle={NAMES[key]} {version}\nzip=plugins/dist/{target.name}\nnotes=plugins/dist/{notes.name}',file=f)


if __name__ == '__main__':
    main()
