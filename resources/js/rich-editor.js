import { Editor, Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import { Table, TableRow, TableCell, TableHeader } from '@tiptap/extension-table';

const ALIGNMENTS = ['left', 'center', 'right', 'justify'];

/**
 * Rata teks lewat kelas (ta-center, dst.) bukan atribut style, karena sanitizer server
 * membuang style. Kelas ini didefinisikan di .rich-content pada app.css.
 */
const TextAlign = Extension.create({
    name: 'textAlign',

    addGlobalAttributes() {
        return [{
            types: ['paragraph', 'heading'],
            attributes: {
                textAlign: {
                    default: 'left',
                    parseHTML: (element) => ALIGNMENTS.find((a) => element.classList.contains(`ta-${a}`)) || 'left',
                    renderHTML: (attributes) => (attributes.textAlign && attributes.textAlign !== 'left'
                        ? { class: `ta-${attributes.textAlign}` }
                        : {}),
                },
            },
        }];
    },

    addCommands() {
        return {
            setTextAlign: (alignment) => ({ commands }) => ['paragraph', 'heading']
                .map((type) => commands.updateAttributes(type, { textAlign: alignment }))
                .some(Boolean),
        };
    },
});

export function createRichEditor(element, content, onUpdate) {
    return new Editor({
        element,
        content,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                link: { openOnClick: false, autolink: false },
            }),
            Image,
            Table.configure({ resizable: false }),
            TableRow,
            TableHeader,
            TableCell,
            TextAlign,
        ],
        editorProps: {
            attributes: { class: 'rich-content min-h-64 px-4 py-3 focus:outline-none' },
        },
        onUpdate,
    });
}
