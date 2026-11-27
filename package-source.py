from pathlib import Path
import zipfile

root=Path(__file__).parent.resolve()
for folder in ['storage/app/private','storage/app/public','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','bootstrap/cache']:
    (root/folder/'.gitignore').write_text('*\n!.gitignore\n',encoding='utf-8')
out=root.parent/'ENCOER-ID-source.zip'
excluded={'.git','vendor','node_modules','qa','__pycache__'}
with zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as z:
    for f in root.rglob('*'):
        rel=f.relative_to(root)
        if any(x in excluded for x in rel.parts) or not f.is_file() or f.is_symlink(): continue
        if f.name in ['.env','ACCESS.local.txt','database.sqlite','.phpunit.result.cache'] or f.suffix.lower()=='.exe' or f.name.startswith('build-') or f.name=='package-source.py': continue
        if rel.parts[0] in ['storage','bootstrap'] and ('cache' in rel.parts or rel.parts[0]=='storage') and f.name!='.gitignore' and rel.as_posix() not in ['bootstrap/app.php','bootstrap/providers.php']: continue
        if rel.as_posix().startswith('public/storage/'):continue
        z.write(f,'encoer-jastip/'+rel.as_posix())
print(str(out))
print('Source archive excludes local secrets, database, uploads, logs and dependencies.')
