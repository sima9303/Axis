(function (blocks, element, blockEditor) {
    function register(name, title, description, inserter) {
        blocks.registerBlockType(name, {
            apiVersion: 3,
            title: title,
            category: 'theme',
            supports: { html: false, inserter: inserter },
            edit: function () {
                return element.createElement('div', blockEditor.useBlockProps(),
                    element.createElement('strong', null, title),
                    element.createElement('p', null, description));
            },
            save: function () { return null; }
        });
    }

    register('axis/masthead', 'Axisのロゴとメニュー',
        '既存のロゴとメインメニューを表示します。個別に編集する場合は、サイトロゴとナビゲーションのブロックに置き換えられます。', true);
    register('axis/content', 'Axisの本文',
        'トップページ、記事、一覧の内容を表示します。トップページの構成はAxis Studioで編集できます。', false);
}(window.wp.blocks, window.wp.element, window.wp.blockEditor));
