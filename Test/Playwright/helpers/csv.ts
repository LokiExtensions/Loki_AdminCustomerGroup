export function parseCsv(contents: string): string[][] {
    const text = contents.replace(/^\uFEFF/, '');
    const rows: string[][] = [];
    let row: string[] = [];
    let cell = '';
    let quoted = false;

    for (let index = 0; index < text.length; index++) {
        const character = text[index];
        if (character === '"') {
            if (quoted && text[index + 1] === '"') {
                cell += '"';
                index++;
            } else {
                quoted = !quoted;
            }
        } else if (!quoted && character === ',') {
            row.push(cell);
            cell = '';
        } else if (!quoted && (character === '\n' || character === '\r')) {
            row.push(cell);
            rows.push(row);
            row = [];
            cell = '';
            if (character === '\r' && text[index + 1] === '\n') {
                index++;
            }
        } else {
            cell += character;
        }
    }

    if (quoted) {
        throw new Error('Unterminated quoted CSV cell');
    }
    if (text.length > 0 && !/[\r\n]$/.test(text)) {
        rows.push([...row, cell]);
    }
    return rows;
}
