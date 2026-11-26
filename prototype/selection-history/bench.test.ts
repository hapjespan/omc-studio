import { describe, expect, it } from 'vitest';
import { variants } from './variants';

const N = 500;
const all = Array.from({ length: N }, (_, i) => `el-${i}`);
const rounds = 5000;

function script(): string[][] {
    let s = 1;
    const rnd = () => (s = (s * 1664525 + 1013904223) % 4294967296) / 4294967296;
    return Array.from({ length: rounds }, (_, r) =>
        r % 10 === 0 ? Array.from({ length: 25 }, () => all[Math.floor(rnd() * N)]) : [all[Math.floor(rnd() * N)]],
    );
}

describe.each(Object.entries(variants))('%s', (name, make) => {
    it('correctness: fresh shrinks only by newly seen ids, repeats are no-ops', () => {
        const v = make(all);
        expect(v.fresh.value.length).toBe(N);
        v.record(['el-1']);
        expect(v.fresh.value.length).toBe(N - 1);
        v.record(['el-1']);
        expect(v.fresh.value.length).toBe(N - 1);
        v.record(['el-2', 'el-3', 'el-3', 'el-1']);
        expect(v.fresh.value.length).toBe(N - 3);
        expect(v.fresh.value).not.toContain('el-2');
    });

    it('cost: 5000 mixed selections, fresh read after each', () => {
        const v = make(all);
        const times: number[] = [];
        const t0 = performance.now();
        for (const ids of script()) {
            const s = performance.now();
            v.record(ids);
            void v.fresh.value.length;
            times.push(performance.now() - s);
        }
        const total = performance.now() - t0;
        const tail = times.slice(-500).reduce((a, b) => a + b, 0) / 500;
        console.log(`${name.padEnd(24)} total ${total.toFixed(1)} ms  last-500 avg ${(tail * 1000).toFixed(1)} us  fresh=${v.fresh.value.length}`);
    });

    it('cost: repeat-only selections of seen ids', () => {
        const v = make(all);
        v.record(all);
        const t0 = performance.now();
        for (let i = 0; i < rounds; i++) {
            v.record([all[i % N]]);
            void v.fresh.value.length;
        }
        console.log(`${name.padEnd(24)} repeat-only ${(performance.now() - t0).toFixed(1)} ms`);
    });
});
