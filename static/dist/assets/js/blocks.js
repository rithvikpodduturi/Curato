(function (wp) {
  const { registerBlockType } = wp.blocks;
  const { createElement: el, Fragment } = wp.element;
  const { InspectorControls } = wp.blockEditor;
  const { PanelBody, TextControl, SelectControl, RangeControl, Placeholder } = wp.components;
  const ServerSideRender = wp.serverSideRender;

  function renderPreview(block, attributes, label) {
    if (ServerSideRender) {
      return el(ServerSideRender, { block, attributes });
    }
    return el(Placeholder, { label: label });
  }

  registerBlockType('curato/leaderboard', {
    title: 'Curato: Top Launches',
    description: 'Display a tabbed Product Hunt-style upvote leaderboard.',
    icon: 'awards',
    category: 'curato',
    attributes: {
      title: { type: 'string', default: 'Top Launches' },
      period: { type: 'string', default: 'today' },
      limit: { type: 'number', default: 10 },
    },
    edit: function (props) {
      const { attributes, setAttributes } = props;
      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: 'Leaderboard Settings', initialOpen: true },
            el(TextControl, {
              label: 'Heading',
              value: attributes.title,
              onChange: (val) => setAttributes({ title: val }),
            }),
            el(SelectControl, {
              label: 'Default Tab',
              value: attributes.period,
              options: [
                { label: 'Today', value: 'today' },
                { label: 'This Week', value: 'week' },
                { label: 'This Month', value: 'month' },
                { label: 'All Time', value: 'all' },
              ],
              onChange: (val) => setAttributes({ period: val }),
            }),
            el(RangeControl, {
              label: 'Items per tab',
              value: attributes.limit,
              min: 3,
              max: 50,
              onChange: (val) => setAttributes({ limit: val }),
            })
          )
        ),
        renderPreview('curato/leaderboard', attributes, 'Curato: Top Launches')
      );
    },
    save: function () {
      return null;
    },
  });

  registerBlockType('curato/submit', {
    title: 'Curato: Submit Form',
    description: 'Let signed-in users submit a product or tool for review.',
    icon: 'plus-alt',
    category: 'curato',
    attributes: {
      title: { type: 'string', default: 'Submit a Product' },
    },
    edit: function (props) {
      const { attributes, setAttributes } = props;
      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: 'Submit Form Settings', initialOpen: true },
            el(TextControl, {
              label: 'Heading (optional)',
              value: attributes.title,
              onChange: (val) => setAttributes({ title: val }),
            })
          )
        ),
        renderPreview('curato/submit', attributes, 'Curato: Submit Form')
      );
    },
    save: function () {
      return null;
    },
  });

  registerBlockType('curato/counter', {
    title: 'Curato: Directory Counter',
    description: 'Display the total count of listings in your directory.',
    icon: 'chart-bar',
    category: 'curato',
    attributes: {
      status: { type: 'string', default: 'publish' },
    },
    edit: function (props) {
      const { attributes, setAttributes } = props;
      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: 'Counter Settings', initialOpen: true },
            el(SelectControl, {
              label: 'Status',
              value: attributes.status,
              options: [
                { label: 'Published', value: 'publish' },
                { label: 'Pending review', value: 'pending' },
                { label: 'Draft', value: 'draft' },
              ],
              onChange: (val) => setAttributes({ status: val }),
            })
          )
        ),
        renderPreview('curato/counter', attributes, 'Curato: Directory Counter')
      );
    },
    save: function () {
      return null;
    },
  });
})(window.wp);
