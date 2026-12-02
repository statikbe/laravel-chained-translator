<?php

declare(strict_types=1);

use Statikbe\LaravelChainedTranslator\Sanitizing\TranslationHtmlSanitizer;

/**
 * Checks that the HTML can't run a script, load a resource or change the page when it's printed unescaped.
 */
function expectSafeHtml(string $html): void
{
    $html = strtolower($html);

    expect($html)
        ->not->toMatch('/\son[a-z]+\s*=/')
        ->not->toContain('javascript:')
        ->not->toContain('vbscript:')
        ->not->toContain('data:')
        ->not->toContain('style')
        ->not->toContain('<!--')
        ->not->toContain('<![cdata[');

    foreach (['script', 'img', 'svg', 'math', 'iframe', 'base', 'meta', 'form', 'input', 'textarea', 'template', 'noscript', 'object', 'embed'] as $element) {
        expect($html)->not->toContain('<' . $element);
    }
}

function sanitizer(): TranslationHtmlSanitizer
{
    return new TranslationHtmlSanitizer();
}

describe('TranslationHtmlSanitizer', function () {
    it('removes XSS vectors', function (string $value) {
        $sanitized = sanitizer()->sanitize($value);

        expectSafeHtml($sanitized);
        expect(TranslationHtmlSanitizer::removedContent($value, $sanitized))->toBeTrue();
        expect(sanitizer()->sanitize($sanitized))->toBe($sanitized);
    })->with([
        'script' => 'KIK<script>alert(1)</script>',
        'uppercase script' => '<SCRIPT>x()</SCRIPT>',
        'script with slash' => '<script/xss>x()</script>',
        'nested script' => '<scr<script>ipt>x()</script>',
        'double less-than' => '<<script>script>x()<</script>/script>',
        'null byte in tag' => "<scri\0pt>x()</script>",
        'img with event handler' => '<img src=x onerror="x()">',
        'img with slashes' => '<img/src=x/onerror=x()>',
        'event handler on allowed element' => '<b title="x" onmouseover="x()">x</b>',
        'event handler on link' => '<a href="https://statik.be" onclick="x()">x</a>',
        'javascript link' => '<a href="javascript:x()">x</a>',
        'javascript link with tab' => "<a href=\"jav\tascript:x()\">x</a>",
        'javascript link with encoded tab' => '<a href="jav&#x09;ascript:x()">x</a>',
        'javascript link with entity' => '<a href="&#106;avascript:x()">x</a>',
        'vbscript link' => '<a href="vbscript:x()">x</a>',
        'data link' => '<a href="data:text/html,<script>x()</script>">x</a>',
        'base64 data link' => '<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>',
        'style attribute' => '<span style="background:url(x)">x</span>',
        'iframe' => '<iframe src="https://evil.test"></iframe>',
        'svg' => '<svg onload="x()"></svg>',
        'script in svg' => '<svg><script>x()</script></svg>',
        'math namespace' => '<math><mtext><b>x</b></mtext></math>',
        'noscript mutation' => '<noscript><p title="</noscript><img src=x onerror=x()>"></noscript>',
        'style element' => '<style>b{background:url(x)}</style><b>x</b>',
        'template' => '<template><script>x()</script></template>',
        'textarea' => '<textarea><script>x()</script></textarea>',
        'base' => '<base href="https://evil.test">',
        'meta refresh' => '<meta http-equiv="refresh" content="0;url=https://evil.test">',
        'form with autofocus' => '<form action="https://evil.test"><input autofocus onfocus=x()></form>',
        'comment hiding a script' => '<!--><script>x()</script>-->',
        'cdata' => '<![CDATA[<script>x()</script>]]>',
        'processing instruction' => '<?php echo 1; ?>',
        'unclosed attribute' => '<a href="https://statik.be',
        'placeholder link with event handler' => '<a href=":url" onclick="x()">x</a>',
    ]);

    it('keeps an escaped script in an attribute escaped', function () {
        $sanitized = sanitizer()->sanitize('<a title="&quot;><script>x()</script>">x</a>');

        expectSafeHtml($sanitized);
        expect($sanitized)->toContain('title="&#34;&gt;&lt;script&gt;');
    });

    it('keeps safe HTML, only normalizing it', function (string $value, string $expected) {
        $sanitized = sanitizer()->sanitize($value);

        expect($sanitized)->toBe($expected);
        expect(TranslationHtmlSanitizer::removedContent($value, $sanitized))->toBeFalse();
        expect(sanitizer()->sanitize($sanitized))->toBe($sanitized);
    })->with([
        'links and bold' => ['<a href="https://statik.be">ok</a> <strong>b</strong>', '<a href="https://statik.be" rel="noopener noreferrer">ok</a> <strong>b</strong>'],
        'relative link' => ['<a href="/privacy">x</a>', '<a href="/privacy" rel="noopener noreferrer">x</a>'],
        'other rel' => ['<a href="https://statik.be" rel="opener">x</a>', '<a href="https://statik.be" rel="noopener noreferrer">x</a>'],
        'target' => ['<a href="https://statik.be" target="_blank">x</a>', '<a href="https://statik.be" target="_blank" rel="noopener noreferrer">x</a>'],
        'encoded characters' => ["<b>it's @ 1=1 &amp; é</b>", '<b>it&#039;s &#64; 1&#61;1 &amp; é</b>'],
        'void and unclosed tags' => ['<UL><li>a<br><li>b<br/></UL><b>c', '<ul><li>a<br /></li><li>b<br /></li></ul><b>c</b>'],
        'pluralization' => ['{0} <b>none</b>|[1,*] <b>:count</b> items', '{0} <b>none</b>|[1,*] <b>:count</b> items'],
        'placeholders in text' => ['<b>:name :Name :NAME</b>', '<b>:name :Name :NAME</b>'],
        'placeholder link' => ['<a href=":url">x</a>', '<a href=":url" rel="noopener noreferrer">x</a>'],
        'single quoted placeholder link' => ["<a href=':url'>x</a>", '<a href=":url" rel="noopener noreferrer">x</a>'],
        'unquoted placeholder link' => ['<a href=:url>x</a>', '<a href=":url" rel="noopener noreferrer">x</a>'],
        'placeholder link with path, query and fragment' => ['<a href=":url/:slug?a=1#top">x</a>', '<a href=":url/:slug?a&#61;1#top" rel="noopener noreferrer">x</a>'],
        'placeholder in a relative link' => ['<a href="/:locale/page">x</a>', '<a href="/:locale/page" rel="noopener noreferrer">x</a>'],
        'placeholder in an absolute link' => ['<a href="https://statik.be/:slug">x</a>', '<a href="https://statik.be/:slug" rel="noopener noreferrer">x</a>'],
        'placeholder in a mailto link' => ['<a href="mailto::email">x</a>', '<a href="mailto::email" rel="noopener noreferrer">x</a>'],
        'anchor link' => ['<a href="#top">top</a>', '<a href="#top" rel="noopener noreferrer">top</a>'],
        'uppercase scheme' => ['<a href="HTTPS://statik.be">x</a>', '<a href="https://statik.be" rel="noopener noreferrer">x</a>'],
        'superscript' => ['Register your samples for <sup>14</sup>C dating', 'Register your samples for <sup>14</sup>C dating'],
        'subscript' => ['H<sub>2</sub>O', 'H<sub>2</sub>O'],
        'small' => ['Price <small>excl. VAT</small>', 'Price <small>excl. VAT</small>'],
        'strikethrough' => ['<s>€49</s> €39', '<s>€49</s> €39'],
        'deleted' => ['<del>old</del> new', '<del>old</del> new'],
        'mark' => ['a <mark>highlighted</mark> word', 'a <mark>highlighted</mark> word'],
        'abbreviation' => ['<abbr title="Value Added Tax">VAT</abbr>', '<abbr title="Value Added Tax">VAT</abbr>'],
        'code' => ['Run <code>php artisan migrate</code>', 'Run <code>php artisan migrate</code>'],
        'blockquote' => ['<blockquote>:quote</blockquote>', '<blockquote>:quote</blockquote>'],
        'headings' => ['<h1>a</h1><h2>b</h2><h3>c</h3><h4>d</h4><h5>e</h5><h6>f</h6>', '<h1>a</h1><h2>b</h2><h3>c</h3><h4>d</h4><h5>e</h5><h6>f</h6>'],
        'misnested tags' => ['<b><i>x</b></i>', '<b><i>x</i></b>'],
        'escaped script text' => ['<b>&lt;script&gt;</b>', '<b>&lt;script&gt;</b>'],
        'greater-than in an attribute' => ['<a title="a>b" href="https://statik.be">x</a>', '<a title="a&gt;b" href="https://statik.be" rel="noopener noreferrer">x</a>'],
        'script in a link query' => ['<a href="https://statik.be/?q=<script>">x</a>', '<a href="https://statik.be/?q&#61;&lt;script&gt;" rel="noopener noreferrer">x</a>'],
        'unicode' => ['<b>😀 émoji العربية</b>', '<b>😀 émoji العربية</b>'],
        'new lines' => ["<p>a</p>\n<p>b</p>", "<p>a</p>\n<p>b</p>"],
    ]);

    it('leaves text without tags unchanged', function (string $value) {
        expect(sanitizer()->sanitize($value))->toBe($value);
    })->with([
        'placeholder' => 'Hallo :name',
        'special characters' => "Tom & Jerry's \"show\" @ 1+1=2 :count",
        'less than a number' => '1<2',
        'heart' => '<3 you',
        'arrows' => '<- back -> a => b',
        'less than or equal' => '<= 5',
        'double less-than' => '<<',
        'empty brackets' => '<>',
        'escaped script text' => '&lt;script&gt;',
        'entity' => '&nbsp;a',
        'pluralization' => '{0} none|[1,*] :count items',
        'new lines' => "line 1\nline 2",
        'empty' => '',
    ]);

    it('treats a less-than sign followed by a letter as a tag, like a browser does', function () {
        // PHP 8.4+ parses HTML with the native parser, which drops the unfinished tag. Before, Symfony uses
        // masterminds/html5, which closes it. Both read it as a tag, not as the text "<b".
        expect(sanitizer()->sanitize('a<b'))->toBeIn(['a', 'a<b></b>']);
    });

    it('encodes a less-than sign before a placeholder, so the replacement cannot start a tag', function () {
        $sanitized = sanitizer()->sanitize('Hi <:name> and </:tag>');

        expect($sanitized)->not->toContain('<:')->not->toContain('</:');
        expect(strtr($sanitized, [':name' => 'img src=x onerror=alert(1)']))->not->toContain('<img');
    });

    it('does not truncate long translations', function () {
        $value = '<p>' . str_repeat('a', 30_000) . '</p>';

        expect(sanitizer()->sanitize($value))->toBe($value);
    });

    it('uses the allowed elements and link schemes that are passed', function () {
        $sanitizer = new TranslationHtmlSanitizer(['strong' => [], 'a' => ['href']], ['mailto'], false);

        expect($sanitizer->sanitize('<strong>a</strong><em>b</em>'))->toBe('<strong>a</strong>');
        expect($sanitizer->sanitize('<a href="https://statik.be">x</a><a href="/x">y</a>'))
            ->toBe('<a rel="noopener noreferrer">x</a><a rel="noopener noreferrer">y</a>');
        // The placeholder link needs https, see sanitize().
        expect($sanitizer->sanitize('<a href=":url">x</a>'))->toBe('<a rel="noopener noreferrer">x</a>');
    });

    it('reads the allowlist from the config', function () {
        config()->set('laravel-chained-translator.sanitize_html.allowed_elements', ['strong' => []]);

        expect(app(TranslationHtmlSanitizer::class)->sanitize('<strong>a</strong><em>b</em>'))->toBe('<strong>a</strong>');
    });

    it('sanitizes nested lines and lists the changes by dotted key', function () {
        $changes = [];
        $lines = sanitizer()->sanitizeLines([
            'plain' => 'Tom & Jerry',
            'nested' => ['bad' => '<b onclick="x()">a</b>', 'good' => '<b>b</b>'],
            'number' => 1,
        ], $changes);

        expect($lines)->toBe([
            'plain' => 'Tom & Jerry',
            'nested' => ['bad' => '<b>a</b>', 'good' => '<b>b</b>'],
            'number' => 1,
        ]);
        expect($changes)->toBe(['nested.bad' => ['<b onclick="x()">a</b>', '<b>a</b>']]);
    });
});
