#!/usr/bin/env python3
"""Compone il pacchetto finale: sito statico + back office (cartella /admin) con codice di installazione.
Uso: python3 build_package.py [--out DIR] [--zip FILE] [--code WK-XXXX-XXXX-XXXX]"""
import argparse, os, secrets, shutil, zipfile, string, sys

here = os.path.dirname(os.path.abspath(__file__))
repo = os.path.dirname(here)
ap = argparse.ArgumentParser()
ap.add_argument('--site-zip', default=os.path.join(repo, 'watoto-sito-statico.zip'))
ap.add_argument('--out', required=True, help='cartella di destinazione (viene ricreata)')
ap.add_argument('--zip', default='')
ap.add_argument('--code', default='')
a = ap.parse_args()

if os.path.exists(a.out):
    shutil.rmtree(a.out)
os.makedirs(a.out)
with zipfile.ZipFile(a.site_zip) as z:
    z.extractall(a.out)
dst = os.path.join(a.out, 'admin')
shutil.copytree(os.path.join(here, 'admin'), dst, ignore=shutil.ignore_patterns('*.log', 'config.php', 'install.key.php', '__pycache__'))

alpha = ''.join(c for c in string.ascii_uppercase + string.digits if c not in 'O0I1L')
code = a.code or 'WK-' + '-'.join(''.join(secrets.choice(alpha) for _ in range(4)) for _ in range(3))
with open(os.path.join(dst, 'storage', 'install.key.php'), 'w') as f:
    f.write("<?php\nreturn '%s';\n" % code)
with open(os.path.join(dst, 'storage', '.gitkeep'), 'w'):
    pass
shutil.copy(os.path.join(here, 'GUIDA-BACKOFFICE.md'), os.path.join(a.out, 'GUIDA-BACKOFFICE.md'))
os.makedirs(os.path.join(a.out, 'assets', 'docs'), exist_ok=True)
open(os.path.join(a.out, 'assets', 'docs', '.gitkeep'), 'w').close()
print('CODICE DI INSTALLAZIONE:', code)
if a.zip:
    with zipfile.ZipFile(a.zip, 'w', zipfile.ZIP_DEFLATED) as z:
        for base, dirs, files in os.walk(a.out):
            for fn in sorted(files):
                p = os.path.join(base, fn)
                z.write(p, os.path.relpath(p, a.out))
    print('ZIP:', a.zip)
