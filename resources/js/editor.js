// Editor tulisan bergaya pengolah kata (TipTap). Hasilnya HTML yang dibersihkan ulang di server.
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { TableKit } from '@tiptap/extension-table';
import Image from '@tiptap/extension-image';
import Youtube from '@tiptap/extension-youtube';
import TextAlign from '@tiptap/extension-text-align';
import Highlight from '@tiptap/extension-highlight';
import { Placeholder, CharacterCount } from '@tiptap/extensions';

export function createEditor({ element, content, placeholder, onUpdate }) {
    return new Editor({
        element,
        content,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                code: false,
                codeBlock: false,
                link: {
                    openOnClick: false,
                    autolink: true,
                    linkOnPaste: true,
                    protocols: ['mailto', 'tel'],
                    HTMLAttributes: { rel: 'noopener noreferrer', target: null },
                    isAllowedUri: (url) => /^(https?:\/\/|mailto:|tel:|\/(?!\/))/i.test(url),
                },
            }),
            TableKit.configure({ table: { resizable: false, HTMLAttributes: {} } }),
            Image.configure({ inline: false }),
            Youtube.configure({ nocookie: true, controls: true, modestBranding: true, width: 640, height: 360 }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            Highlight,
            Placeholder.configure({ placeholder }),
            CharacterCount,
        ],
        editorProps: {
            attributes: { class: 'prose-site', 'aria-label': 'Isi tulisan', role: 'textbox', 'aria-multiline': 'true' },
        },
        onUpdate: ({ editor }) => onUpdate(editor),
        onSelectionUpdate: ({ editor }) => onUpdate(editor, true),
        onTransaction: ({ editor }) => onUpdate(editor, true),
    });
}
