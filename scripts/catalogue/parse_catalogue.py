"""Deterministic source-slice catalogue parser. No translation or prose rewriting.

The optional handbook supplies existing translations and hashes identifying untouched
legacy fields; it never supplies catalogue Arabic. Runtime import uses only artifacts.
"""
from pathlib import Path
import argparse
import hashlib
import json
import re

ROOT = Path(__file__).resolve().parents[2]
CODE = r'(?:AR|QR|QS|ST|HD|FQ|SN|SR|AQ|MQ)\d{2}'


def digest(value):
    return hashlib.sha256(json.dumps(value, ensure_ascii=False, separators=(',', ':')).encode()).hexdigest()


def parse(source, toc, handbook=None):
    pages = {int(m[1]): m[2] for m in re.finditer(r'===== PAGE (\d+) =====\n(.*?)(?====== PAGE |\Z)', source, re.S)}
    old = {r['code']: r for r in (handbook or {}).get('programs', [])}
    rows = []
    for page, body in pages.items():
        code_match = re.search(r'^('+CODE+r')(استكمال مقترح)?\s*$', body, re.M)
        if not code_match:
            continue
        code = code_match[1]
        titles = [r['title'] for r in toc if r['page'] == page and r['level'] == 1]
        title = body[code_match.end():].split('الدخول والجمهور', 1)[0].strip().split('\n\n', 1)[0]
        comparable = lambda text: re.sub(r'[\u064b-\u065f\u0670]', '', ' '.join(text.split()))
        assert len(titles) == 1 and comparable(titles[0]) == comparable(title), f'{code}: title/TOC mismatch'

        def between(start, end):
            return body.split(start, 1)[1].split(end, 1)[0].strip()

        summary = between(title, 'الدخول والجمهور')
        audience = between('الدخول والجمهور', 'الوقت المرجعي')
        timing = between('الوقت المرجعي', 'طريقة التدريس')
        method = between('طريقة التدريس', 'المحاور وملخص ما يدرس')
        unit_body = between('المحاور وملخص ما يدرس', 'الاختبارات والتصحيح')
        units = []
        for i in range(1, 5):
            match = re.search(r'^'+str(i)+r' ([^\n]+)\n+(.*?)(?=\n[1-4] |\Z)', unit_body, re.S | re.M)
            assert match, f'{code}: missing unit {i}'
            units.append({'title': match[1].strip(), 'summary': match[2].strip()})
        assert len([r for r in toc if r['page'] == page and r['level'] == 3]) == 4, f'{code}: TOC units'
        assessment = between('الاختبارات والتصحيح', 'الانتقال التالي:')
        next_step = between('الانتقال التالي:', 'المواد والمراجع:')
        references = between('المواد والمراجع:', 'أفئدة | دليل البرامج وملخصات التقييم')
        nums = re.search(r'(\d+) لقاءً × (\d+) دقيقة', timing)
        weeks = re.search(r'(\d+) أسبوع', timing)
        assert nums and weeks, f'{code}: reference time'
        if code.startswith('AR'): category = 'arabic'
        elif code.startswith('QR'):
            n = int(code[2:]); category = 'recitation' if n <= 7 else 'memorization' if n <= 10 else 'qiraat'
        else: category = {'QS': 'quran-sciences', 'ST': 'quran-stories', 'HD': 'hadith', 'FQ': 'fiqh', 'SN': 'sunna', 'SR': 'biographies', 'AQ': 'islamic-knowledge', 'MQ': 'islamic-knowledge'}[code[:2]]
        row = {'code': code, 'page': page, 'title': {'ar': title}, 'summary': summary, 'audience': audience,
               'reference_time': timing, 'teaching_method': method, 'units': units,
               'staff_notes': {'assessments_and_decisions': assessment, 'next_step': next_step, 'references': references},
               'next_codes': list(dict.fromkeys(re.findall(CODE, next_step))),
               'entry_codes': list(dict.fromkeys(re.findall(CODE, audience))),
               'category_slug': category, 'proposed': bool(code_match[2]),
               'sessions_count': int(nums[1]), 'minutes_per_session': int(nums[2]), 'weeks': int(weeks[1]),
               'legacy_hashes': {}}
        if code in old:
            legacy = old[code]
            for locale in ['en', 'fr']:
                if legacy.get('title_'+locale): row['title'][locale] = legacy['title_'+locale]
            legacy_content = {'units': [{'title': u['title'], 'lessons': [{'title': l['title'], 'content': l.get('content', '')} for l in u['lessons']]} for u in legacy['units']],
                              'mid_assessment': legacy.get('student_mid_assessment', []), 'final_assessment': legacy.get('student_final_assessment', []), 'assignment_followup': legacy.get('student_assignment_followup', '')}
            values = {'title.ar': legacy['title_ar'], 'description.ar': '\n'.join(legacy.get('student_description', [])),
                      'content': legacy_content, 'prerequisites': legacy['prerequisites'], 'level': legacy['level'], 'age_range': legacy['age'],
                      'sessions_count': legacy['sessions'], 'minutes_per_session': legacy['minutes_per_session'], 'weeks': legacy['weeks']}
            staff_keys = {'staff_only', 'header', 'admission', 'meetings_role', 'mid_assessment', 'final_assessment', 'scale_decision', 'assignment_followup', 'prerequisite_text', 'pages'}
            values['staff_notes'] = {k: v for k, v in legacy.items() if k in staff_keys}
            values.update({f'content.units.{i}.title': u['title'] for i, u in enumerate(legacy['units'])})
            row['legacy_hashes'] = {path: digest(value) for path, value in values.items()}
        # All catalogue Arabic must remain contiguous source slices, including PDF line breaks.
        strings = [title, summary, audience, timing, method, *row['staff_notes'].values()]
        strings += [v for u in units for v in u.values()]
        assert all(v and v in source for v in strings), f'{code}: non-verbatim text'
        rows.append(row)
    assert len(rows) == 58 and len({r['code'] for r in rows}) == 58, 'Expected 58 unique cards'
    assert sum(r['proposed'] for r in rows) == 6, 'Expected six proposed cards'
    return {'source_sha256': hashlib.sha256(source.encode()).hexdigest(), 'programs': rows}


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--handbook', type=Path, default=ROOT.parent / 'affidah/handbook/programs.json')
    args = ap.parse_args()
    directory = ROOT / 'data/catalogue'
    source = (directory / 'catalogue.txt').read_text(encoding='utf-8')
    toc = json.loads((directory / 'toc.json').read_text(encoding='utf-8'))
    handbook = json.loads(args.handbook.read_text(encoding='utf-8')) if args.handbook.is_file() else None
    data = parse(source, toc, handbook)
    (directory / 'programs.json').write_text(json.dumps(data, ensure_ascii=False, indent=2)+'\n', encoding='utf-8')
    report = ['# Catalogue parse report', '', '3 Nov 2026. Deterministic source slices; no prose translated or normalized.', '',
              f"Source SHA-256 (UTF-8, LF): `{data['source_sha256']}`", '',
              '58 unique programs: 52 core + 6 proposed; 232 units with verbatim titles and summaries.',
              f"Existing handbook title translations/baseline hashes available for {sum(bool(r['legacy_hashes']) for r in data['programs'])} programs.",
              'Proposed en/fr titles and all catalogue en/fr prose are absent; public UI must show copy pending.',
              'Assessment/decision/reference/next-step wording is private. Entry/next-step code references remain advisory unless a mandatory prerequisite is unambiguous; runtime import preserves legacy requirements.', '',
              '| Code | Page | Category | Units | Proposed |', '|---|---|---|---|---|']
    report += [f"| {r['code']} | {r['page']} | {r['category_slug']} | {len(r['units'])} | {'yes' if r['proposed'] else 'no'} |" for r in data['programs']]
    report += ['', '## Not verified', 'Import counts, editorial approval, registration readiness and browser rendering are not proven by parsing.']
    (directory / 'parse-report.md').write_text('\n'.join(report)+'\n', encoding='utf-8')
    print('Parsed 58 cards / 232 units; all catalogue Arabic is verbatim.')


if __name__ == '__main__':
    main()
