import sys, json
for l in sys.stdin:
    try:
        d = json.loads(l)
    except Exception:
        print(l.strip()); continue
    print(d['device'], d['run'], 'window', d['windowMs'], 'start', d['scrollStart'], 'frames', d['frames'], '>50', d['over50'], '>34', d['over34'], 'p95', d['p95'], 'max', d['max'], 'live', d['live'], 'loaf', len(d['loaf']), d['workers'], d['errors'])
    print('   marks', d['marks'])
    for e in d['loaf']:
        print('   LoAF', e['start'], e['duration'], 'block', e['blocking'], 'render', e.get('render'), 'layout', e.get('layout'), [(s['src'], s['invoker'][-40:], s['duration']) for s in e['scripts']])
