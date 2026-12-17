#!/usr/bin/env python3
"""Build pkg_pufferfish: check versions, minify, stamp the install check, zip.

    python3 build.py            # build dist/pkg_pufferfish-<version>.zip (+ source zip)
    python3 build.py --no-min   # skip minifying (uses the .min files already there)

Needs Python 3.9+ and Node (npx fetches terser and csso the first time).
Test builds (0.x) are not published: the update XML is made in the update-server
chat, and GitHub is the Git Updates chat's job. This script only builds.
"""

import hashlib
import re
import subprocess
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
DIST = ROOT / 'dist'
PLG = ROOT / 'plg_content_pufferfish'
BTN = ROOT / 'plg_editors-xtd_pufferfish'
BTN_JS = BTN / 'media/js/insert.js'
MEDIA = PLG / 'media'
JS = MEDIA / 'js/pufferfish.js'
CHK_JS = MEDIA / 'js/checker.js'
FX_JS = MEDIA / 'js/fx.js'
CSS = MEDIA / 'css/pufferfish.css'
PHP_MIN = '8.2'


def fail(msg):
    print(f'\n✗ {msg}')
    sys.exit(1)


def xml_version(path):
    m = re.search(r'<version>([^<]+)</version>', path.read_text(encoding='utf-8'))
    return m.group(1).strip() if m else None


def header_version(path):
    m = re.search(r'/\*! Pufferfish (?:[A-Za-z ]+? )?([0-9][^ |]*)', path.read_text(encoding='utf-8'))
    return m.group(1) if m else None


def check_versions():
    want = xml_version(ROOT / 'pkg_pufferfish.xml')
    found = {
        'pkg_pufferfish.xml': want,
        'plugin pufferfish.xml': xml_version(PLG / 'pufferfish.xml'),
        'pufferfish.js header': header_version(JS),
        'pufferfish.css header': header_version(CSS),
        'button plugin xml': xml_version(BTN / 'pufferfish.xml'),
        'insert.js header': header_version(BTN_JS),
        'checker.js header': header_version(CHK_JS),
        'fx.js header': header_version(FX_JS),
    }
    m = re.search(r'"version":\s*"([^"]+)"', (MEDIA / 'joomla.asset.json').read_text(encoding='utf-8'))
    found['joomla.asset.json'] = m.group(1) if m else None
    m = re.search(r"version: '([^']+)'", JS.read_text(encoding='utf-8'))
    found['pufferfish.js API version'] = m.group(1) if m else None
    for p in [ROOT / 'script.php', *sorted(PLG.rglob('*.php')), *sorted(BTN.rglob('*.php'))]:
        m = re.search(r'@version\s+(\S+)', p.read_text(encoding='utf-8'))
        found[f'{p.relative_to(ROOT)} @version'] = m.group(1) if m else None
    bad = {k: v for k, v in found.items() if v != want}
    if bad:
        fail('Versions disagree (want ' + str(want) + '):\n  ' + '\n  '.join(f'{k}: {v}' for k, v in bad.items()))
    readme = (ROOT / 'README.md').read_text(encoding='utf-8')
    if not re.search(rf'^### {re.escape(want)}\b', readme, re.M):
        fail(f'README.md has no "### {want}" changelog entry.')
    print(f'✓ Version {want} everywhere ({len(found)} places) and in the README changelog')
    return want


def check_css_order(css, where):
    """Rules keep their properties in alphabetical order (house style). Custom properties are skipped."""
    flat = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    flat = re.sub(r'@(media|supports)[^{]*\{', '', flat)
    flat = re.sub(r'@keyframes[^{]*\{(?:[^{}]*\{[^}]*\})*\s*\}', '', flat)
    problems = []
    for sel, body in re.findall(r'([^{}]+)\{([^{}]*)\}', flat):
        if ':root' in sel or '\n' in body.strip():
            continue
        props = [p.split(':', 1)[0].strip() for p in re.split(r';(?![^()]*\))', body) if ':' in p]
        props = [p for p in props if not p.startswith('--')]
        if props != sorted(props):
            problems.append(sel.strip())
    if problems:
        fail(f'{where}: properties out of order in\n  ' + '\n  '.join(problems))


def run(cmd):
    r = subprocess.run(cmd, cwd=ROOT, capture_output=True, text=True)
    if r.returncode:
        fail(' '.join(cmd) + '\n' + r.stderr)


def minify():
    run(['npx', '--yes', 'terser@5', str(JS.relative_to(ROOT)), '--compress', '--mangle',
         '--comments', '/^!/', '-o', str(JS.with_suffix('.min.js').relative_to(ROOT))])
    run(['npx', '--yes', '-p', 'csso-cli@4', 'csso', str(CSS.relative_to(ROOT)), '--no-restructure',
         '-o', str(CSS.with_suffix('.min.css').relative_to(ROOT))])
    run(['npx', '--yes', 'terser@5', str(BTN_JS.relative_to(ROOT)), '--compress', '--mangle',
         '--comments', '/^!/', '-o', str(BTN_JS.with_suffix('.min.js').relative_to(ROOT))])
    run(['npx', '--yes', 'terser@5', str(CHK_JS.relative_to(ROOT)), '--compress', '--mangle',
         '--comments', '/^!/', '-o', str(CHK_JS.with_suffix('.min.js').relative_to(ROOT))])
    run(['npx', '--yes', 'terser@5', str(FX_JS.relative_to(ROOT)), '--compress', '--mangle',
         '--comments', '/^!/', '-o', str(FX_JS.with_suffix('.min.js').relative_to(ROOT))])
    head = re.match(r'/\*!.*?\*/', CSS.read_text(encoding='utf-8'), re.S).group(0)
    mini = CSS.with_suffix('.min.css')
    text = mini.read_text(encoding='utf-8')
    if not text.startswith('/*!'):
        mini.write_text(head + '\n' + text, encoding='utf-8')
    print('✓ Minified pufferfish.js, pufferfish.css, insert.js, checker.js and fx.js')


def zip_dir(src, dest):
    with zipfile.ZipFile(dest, 'w', zipfile.ZIP_DEFLATED) as z:
        for p in sorted(src.rglob('*')):
            if p.is_dir() or p.name in ('.DS_Store',):
                continue
            z.write(p, p.relative_to(src).as_posix())


def sha(data):
    return hashlib.sha256(data.replace(b'\r\n', b'\n')).hexdigest()


def build_zips(version):
    DIST.mkdir(exist_ok=True)
    stage = DIST / 'packages'
    stage.mkdir(exist_ok=True)
    child = stage / 'plg_content_pufferfish.zip'
    zip_dir(PLG, child)
    child2 = stage / 'plg_editors-xtd_pufferfish.zip'
    zip_dir(BTN, child2)

    files = {
        'pkg_pufferfish.xml': (ROOT / 'pkg_pufferfish.xml').read_bytes(),
        'language/en-GB/pkg_pufferfish.sys.ini': (ROOT / 'language/en-GB/pkg_pufferfish.sys.ini').read_bytes(),
        'packages/plg_content_pufferfish.zip': child.read_bytes(),
        'packages/plg_editors-xtd_pufferfish.zip': child2.read_bytes(),
    }
    expected = ',\n'.join(f"                    '{k}' => '{sha(v)}'" for k, v in sorted(files.items()))
    script = (ROOT / 'script.php').read_text(encoding='utf-8')
    if 'array(/*EXPECTED*/)' not in script:
        fail('script.php has lost its array(/*EXPECTED*/) placeholder.')
    stamped = script.replace('array(/*EXPECTED*/)', 'array(\n' + expected + ',\n                )')

    pkg = DIST / f'pkg_pufferfish-{version}.zip'
    with zipfile.ZipFile(pkg, 'w', zipfile.ZIP_DEFLATED) as z:
        z.writestr('script.php', stamped)
        for k, v in files.items():
            z.writestr(k, v)
    child.unlink()
    child2.unlink()
    stage.rmdir()

    src = DIST / f'pufferfish-{version}-source.zip'
    with zipfile.ZipFile(src, 'w', zipfile.ZIP_DEFLATED) as z:
        for p in sorted(ROOT.rglob('*')):
            rel = p.relative_to(ROOT)
            if p.is_dir() or rel.parts[0] in ('dist', 'node_modules', '__pycache__', '.git'):
                continue
            z.write(p, f'pufferfish/{rel.as_posix()}')
    return pkg, src


def main():
    version = check_versions()
    check_css_order(CSS.read_text(encoding='utf-8'), 'pufferfish.css')
    print('✓ CSS properties in order')
    for php in [ROOT / 'script.php', *sorted(PLG.rglob('*.php')), *sorted(BTN.rglob('*.php'))]:
        r = subprocess.run(['php', '-l', str(php)], capture_output=True, text=True)
        if r.returncode:
            fail(f'PHP syntax: {php.relative_to(ROOT)}\n{r.stdout}{r.stderr}')
    print('✓ PHP files parse')
    if '--no-min' not in sys.argv:
        minify()
    pkg, src = build_zips(version)
    digest = hashlib.sha256(pkg.read_bytes()).hexdigest()
    print(f'✓ {pkg.relative_to(ROOT)}  ({pkg.stat().st_size / 1024:.1f} KB)')
    print(f'✓ {src.relative_to(ROOT)}')
    print(f'\nSHA-256  {digest}  pkg_pufferfish-{version}.zip')
    print(f'Needs    Joomla 5 and 6, PHP {PHP_MIN}+')


if __name__ == '__main__':
    main()
