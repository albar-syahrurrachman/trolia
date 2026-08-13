import subprocess
from pathlib import Path

root = Path(r'd:/trolia/trolia_mobile')
log_file = root / 'launcher_icon_full_output.txt'
commands = [
    ('DIR assets\\icon', ['cmd', '/c', 'dir', 'assets\\icon']),
    ('FLUTTER PUB GET', ['flutter', 'pub', 'get']),
    ('DART RUN FLUTTER_LAUNCHER_ICONS', ['dart', 'run', 'flutter_launcher_icons']),
]
with open(log_file, 'w', encoding='utf-8') as out:
    out.write(f'ROOT: {root}\n')
    out.write(f'PWD: {root}\n\n')
    for label, cmd in commands:
        out.write(f'==== {label} ====\n')
        try:
            proc = subprocess.run(cmd, cwd=root, capture_output=True, text=True, shell=False, timeout=1200)
            out.write(f'COMMAND: {cmd}\n')
            out.write(f'RETURNCODE: {proc.returncode}\n')
            out.write('STDOUT:\n')
            out.write(proc.stdout or '')
            out.write('\nSTDERR:\n')
            out.write(proc.stderr or '')
        except Exception as e:
            out.write(f'EXCEPTION: {repr(e)}\n')
        out.write('\n')
    dirs = [
        ('mipmap-anydpi-v26', root / 'android' / 'app' / 'src' / 'main' / 'res' / 'mipmap-anydpi-v26'),
        ('mipmap-xxxhdpi', root / 'android' / 'app' / 'src' / 'main' / 'res' / 'mipmap-xxxhdpi'),
    ]
    for label, d in dirs:
        out.write(f'==== DIR {label} ====\n')
        out.write(f'EXISTS: {d.exists()}\n')
        if d.exists():
            for p in sorted(d.iterdir()):
                try:
                    out.write(f'{p.name}\t{p.stat().st_size}\n')
                except Exception as e:
                    out.write(f'{p.name}\tERROR_STAT:{e}\n')
        out.write('\n')
    anydpi_xml = root / 'android' / 'app' / 'src' / 'main' / 'res' / 'mipmap-anydpi-v26' / 'ic_launcher.xml'
    out.write('==== IC_LAUNCHER.XML ====\n')
    out.write(f'EXISTS: {anydpi_xml.exists()}\n')
    if anydpi_xml.exists():
        out.write(anydpi_xml.read_text(encoding='utf-8'))
