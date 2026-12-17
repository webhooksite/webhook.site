angular.module('hljs', []).directive('hljs', function () {
    return {
        restrict: 'A',
        template: '<pre><code class="hljs"></code></pre>',
        link: function (scope, elm, attrs) {
            const code = elm.find('code');
            scope.$watch(attrs.hljsSource, function (source) {
                if (!source) {
                    code.html('');
                    return;
                }
                const result = hljs.highlightAuto(String(source));
                code.attr('class', 'hljs ' + (result.language || ''));
                code.html(result.value);
            });
        },
    };
});
