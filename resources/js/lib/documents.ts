/** "840 KB", "2.4 MB", "512 bytes". Kilobytes are 1024 bytes, as file managers show them. */
export function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return bytes === 1 ? '1 byte' : `${bytes} bytes`;
    }

    const kb = bytes / 1024;

    if (kb < 1024) {
        return `${Math.round(kb)} KB`;
    }

    const mb = kb / 1024;

    if (mb < 1024) {
        return `${mb < 10 ? mb.toFixed(1) : Math.round(mb)} MB`;
    }

    return `${(mb / 1024).toFixed(1)} GB`;
}

/** "Report.final.pdf" -> "Report.final", the default name for an upload. */
export function nameFromFile(fileName: string): string {
    const dot = fileName.lastIndexOf('.');

    return (dot > 0 ? fileName.slice(0, dot) : fileName).slice(0, 160);
}
