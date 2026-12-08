import { describe, expect, it } from 'vite-plus/test';
import { renderMarkdown } from './markdown';

describe('renderMarkdown', () => {
    it('escapes HTML so AI output can never inject markup', () => {
        const html = renderMarkdown(
            '<script>alert(1)</script> <img src=x onerror=alert(1)>',
        );
        expect(html).not.toContain('<script');
        expect(html).not.toContain('<img');
        expect(html).toContain('&lt;script&gt;');
    });

    it('renders lists, bold and code', () => {
        const html = renderMarkdown(
            '**Paso 1**\n\n- uno\n- `x = 2`\n\n```js\nlet a = 1;\n```',
        );
        expect(html).toContain('<strong>Paso 1</strong>');
        expect(html).toContain(
            '<ul><li>uno</li><li><code>x = 2</code></li></ul>',
        );
        expect(html).toContain('<pre><code>let a = 1;</code></pre>');
    });
});
