import { describe, expect, it } from 'vitest';
import { formatBytes, nameFromFile } from './documents';

describe('formatBytes', () => {
    it('reads like a file manager', () => {
        expect(formatBytes(1)).toBe('1 byte');
        expect(formatBytes(512)).toBe('512 bytes');
        expect(formatBytes(860_000)).toBe('840 KB');
        expect(formatBytes(2_500_000)).toBe('2.4 MB');
        expect(formatBytes(15 * 1024 * 1024)).toBe('15 MB');
        expect(formatBytes(3 * 1024 ** 3)).toBe('3.0 GB');
    });
});

describe('nameFromFile', () => {
    it('drops only the last extension', () => {
        expect(nameFromFile('Sale agreement.final.pdf')).toBe(
            'Sale agreement.final',
        );
        expect(nameFromFile('PAN')).toBe('PAN');
        expect(nameFromFile('.env')).toBe('.env');
    });
});
