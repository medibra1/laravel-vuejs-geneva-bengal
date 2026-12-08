<?php

return [
    'encoding' => 'UTF-8',
    'finalize' => true,
    'ignoreNonStrings' => false,
    'cachePath' => storage_path('app/purifier'),
    'cacheFileMode' => 0755,

    'settings' => [
        'default' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'HTML.Allowed' => 'div,b,strong,i,em,u,a[href|title],ul,ol,li,p[style],br,span[style],img[width|height|alt|src]',
            'CSS.AllowedProperties' => 'font,font-size,font-weight,font-style,font-family,text-decoration,padding-left,color,background-color,text-align',
            'AutoFormat.AutoParagraph' => true,
            'AutoFormat.RemoveEmpty' => true,
        ],

        // Used for pages.body — the only field edited through
        // RichTextEditor.vue (TipTap). Allowlist matches exactly what the
        // editor can produce: StarterKit marks/nodes, links (plus the
        // `cms-button` class for call-to-action links), images, text
        // alignment (inline text-align only), horizontal rules and YouTube
        // embeds. Anything else (script, style, on* attributes, other
        // iframes...) is stripped rather than escaped.
        'cms' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'HTML.Allowed' => 'p[style],br,strong,em,s,u,h2[style],h3[style],h4,ul,ol,li,blockquote,hr,a[href|title|target|rel|class],img[src|alt|width|height],iframe[src|width|height|frameborder]',
            'CSS.AllowedProperties' => 'text-align',
            'Attr.AllowedClasses' => ['cms-button'],
            'HTML.TargetBlank' => true,
            'HTML.Nofollow' => true,
            // Embeds limited to YouTube's own player URLs — any other
            // iframe source is dropped.
            'HTML.SafeIframe' => true,
            'URI.SafeIframeRegexp' => '%^https://www\\.(youtube|youtube-nocookie)\\.com/embed/%',
            'URI.AllowedSchemes' => ['http' => true, 'https' => true, 'mailto' => true],
            'AutoFormat.AutoParagraph' => false,
            'AutoFormat.RemoveEmpty' => true,
        ],
    ],
];
