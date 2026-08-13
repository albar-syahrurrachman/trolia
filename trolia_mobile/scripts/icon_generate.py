import os
import subprocess
from pathlib import Path

root = Path('d:/trolia/trolia_mobile')
assets_icon = root / 'assets' / 'icon'
old_name = 'trolia logo no border.png'
new_name = 'trolia_logo_no_border.png'
log_path = root / 'icon_generate_log.txt'

with open(log_path, 'w', encoding='utf-8') as log:
    log.write(f'root exists: {root.exists()}\n')
    log.write(f'assets_icon exists: {assets_icon.exists()}\n')
    if assets_icon.exists():
        log.write('assets icon files before rename:\n')
        for p in sorted(assets_icon.iterdir()):
            log.write(f'  {p.name}\n')
        if (assets_icon / old_name).exists():
            log.write(f'Renaming {old_name} to {new_name}\n')
            (assets_icon / old_name).rename(assets_icon / new_name)
        else:
            log.write(f'{old_name} not found, no rename\n')
        log.write('assets icon files after rename:\n')
        for p in sorted(assets_icon.iterdir()):
            log.write(f'  {p.name}\n')

    log.write('\nRunning flutter pub get...\n')
    try:
        result = subprocess.run(['flutter', 'pub', 'get'], cwd=str(root), capture_output=True, text=True, timeout=600)
        log.write(f'PUBGET returncode: {result.returncode}\n')
        log.write(result.stdout + '\n' + result.stderr + '\n')
    except Exception as e:
        log.write(f'PUBGET exception: {e}\n')

    log.write('\nRunning dart run flutter_launcher_icons...\n')
    try:
        result = subprocess.run(['dart', 'run', 'flutter_launcher_icons'], cwd=str(root), capture_output=True, text=True, timeout=600)
        log.write(f'ICONRUN returncode: {result.returncode}\n')
        log.write(result.stdout + '\n' + result.stderr + '\n')
    except Exception as e:
        log.write(f'ICONRUN exception: {e}\n')

    log.write('\nGenerated mipmap dirs:\n')
    for density in ['mipmap-mdpi','mipmap-hdpi','mipmap-xhdpi','mipmap-xxhdpi','mipmap-xxxhdpi','mipmap-anydpi-v26']:
        p = root / 'android' / 'app' / 'src' / 'main' / 'res' / density
        log.write(f'{density}: exists={p.exists()}\n')
        if p.exists():
            for f in sorted(p.iterdir()):
                log.write(f'  {f.name}\n')

    log.write('\nios AppIcon.appiconset files:\n')
    appicon = root / 'ios' / 'Runner' / 'Assets.xcassets' / 'AppIcon.appiconset'
    if appicon.exists():
        for f in sorted(appicon.iterdir()):
            log.write(f'  {f.name}\n')
    else:
        log.write('AppIcon.appiconset not found\n')
    log.write('\nAndroidManifest snippet:\n')
    manifest = root / 'android' / 'app' / 'src' / 'main' / 'AndroidManifest.xml'
    if manifest.exists():
        for line in manifest.read_text(encoding='utf-8').splitlines()[10:35]:
            log.write(line + '\n')
    else:
        log.write('AndroidManifest.xml not found\n')
