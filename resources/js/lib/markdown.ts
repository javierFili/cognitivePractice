/**
 * Minimal, safe Markdown → HTML for AI answers. Everything is HTML-escaped first; only a small whitelist of
 * constructs is produced (paragraphs, lists, bold, italics, inline code, fenced code). No links, no raw HTML.
 */
function escape(s: string): string {
    return s
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function inline(s: string): string {
    return s
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>');
}

export function renderMarkdown(source: string): string {
    const blocks: string[] = [];
    const parts = escape(source ?? '').split(/```[a-zA-Z0-9]*\n?/);

    parts.forEach((part, i) => {
        if (i % 2 === 1) {
            blocks.push(`<pre><code>${part.replace(/\n$/, '')}</code></pre>`);

            return;
        }
        let list: { ordered: boolean; items: string[] } | null = null;
        const flush = () => {
            if (list) {
                const tag = list.ordered ? 'ol' : 'ul';
                blocks.push(
                    `<${tag}>${list.items.map((it) => `<li>${inline(it)}</li>`).join('')}</${tag}>`,
                );
                list = null;
            }
        };
        let paragraph: string[] = [];
        const flushParagraph = () => {
            if (paragraph.length) {
                blocks.push(`<p>${inline(paragraph.join('<br>'))}</p>`);
                paragraph = [];
            }
        };
        for (const line of part.split('\n')) {
            const bullet = line.match(/^\s*[-*]\s+(.*)$/);
            const numbered = line.match(/^\s*\d+[.)]\s+(.*)$/);
            const heading = line.match(/^\s*#{1,6}\s+(.*)$/);
            if (bullet || numbered) {
                flushParagraph();
                const ordered = !!numbered;
                if (list && list.ordered !== ordered) flush();
                list ??= { ordered, items: [] };
                list.items.push((bullet ?? numbered)![1]);
            } else if (heading) {
                flush();
                flushParagraph();
                blocks.push(`<p><strong>${inline(heading[1])}</strong></p>`);
            } else if (line.trim() === '') {
                flush();
                flushParagraph();
            } else {
                flush();
                paragraph.push(line);
            }
        }
        flush();
        flushParagraph();
    });

    return blocks.join('');
}
