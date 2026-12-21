"""Valida el contrato de datos antes de desplegar. Requiere python-jsonschema."""
import json
from pathlib import Path
from jsonschema import Draft202012Validator, FormatChecker

root = Path(__file__).resolve().parents[2]
src = root / 'community/seed'
target = root / 'extensions/university/community/config'
for file in ('nexou.seed.json', 'seed.schema.json'):
    assert (src/file).read_bytes() == (target/file).read_bytes(), f'Copias diferentes de {file}'
assert (root/'community/policies/foro.txt').read_bytes() == (target/'community_rules.txt').read_bytes()
seed = json.loads((src/'nexou.seed.json').read_text(encoding='utf-8'))
schema = json.loads((src/'seed.schema.json').read_text(encoding='utf-8'))
Draft202012Validator.check_schema(schema)
Draft202012Validator(schema, format_checker=FormatChecker()).validate(seed)

def unique(values, message):
    values = list(values)
    assert len(values) == len(set(values)), message
    return set(values)

all_forums = [f for c in seed['categories'] for f in c['forums']]
unique([c['slug'] for c in seed['categories']] + [f['slug'] for f in all_forums], 'Slugs de foros duplicados')
forum_ids = {f['slug'] for f in all_forums}
group_ids = unique((g['slug'] for g in seed['groups']), 'Grupos duplicados')
fields = {f['key']: f for f in seed['profile_fields']}
assert len(fields) == len(seed['profile_fields']), 'Campos duplicados'
users = seed['demo']['users']
user_ids = unique((u['username'] for u in users), 'Usuarios duplicados')
unique((u['email'].lower() for u in users), 'Emails duplicados')
for u in users:
    assert u['group'] in group_ids
    for key, value in u['profile'].items():
        assert key in fields
        if fields[key]['type'] == 'dropdown':
            assert value in fields[key]['choices']
    assert all(not f['required'] or f['key'] in u['profile'] for f in fields.values())
unique((t['slug'] for t in seed['demo']['topics']), 'Slugs de temas duplicados')
for t in seed['demo']['topics']:
    assert t['forum'] in forum_ids and t['author'] in user_ids
print(f"OK: {len(seed['categories'])} categorías, {len(all_forums)} foros, {len(group_ids)} grupos, "
      f"{len(fields)} campos, {len(users)} usuarios demo, {len(seed['demo']['topics'])} temas demo.")
