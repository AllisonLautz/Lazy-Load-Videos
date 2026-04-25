const { addFilter } = wp.hooks;
const { RadioControl, Spinner } = wp.components;
const { useSelect, useDispatch } = wp.data;
const { createElement: el } = wp.element;

// Maps taxonomy slug → the post attribute key used by the editor
const TAXONOMY_ATTRIBUTE_MAP = {
    category: 'categories',
    apps: 'apps',
};

function RadioTaxonomySelector({ slug }) {
    const attributeKey = TAXONOMY_ATTRIBUTE_MAP[slug];
    const { editPost } = useDispatch('core/editor');

    const terms = useSelect(
        (select) => select('core').getEntityRecords('taxonomy', slug, { per_page: -1 }),
        [slug]
    );

    const selectedTermId = useSelect(
        (select) => {
            const val = select('core/editor').getEditedPostAttribute(attributeKey);
            return Array.isArray(val) && val.length > 0 ? val[0] : null;
        },
        [attributeKey]
    );

    if (terms === null) return el(Spinner);
    if (terms.length === 0) return null;

    const options = [
        { label: '— None —', value: '' },
        ...terms.map((term) => ({ label: term.name, value: String(term.id) })),
    ];

    return el(RadioControl, {
        selected: selectedTermId !== null ? String(selectedTermId) : '',
        options,
        onChange: (val) => {
            editPost({ [attributeKey]: val !== '' ? [parseInt(val, 10)] : [] });
        },
    });
}

addFilter(
    'editor.PostTaxonomyType',
    'llv/radio-taxonomy',
    (OriginalComponent) => (props) => {
        const { slug } = props;

        if (!Object.keys(TAXONOMY_ATTRIBUTE_MAP).includes(slug)) {
            return el(OriginalComponent, props);
        }

        return el(RadioTaxonomySelector, { slug });
    }
);