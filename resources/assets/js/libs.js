import './globals.js';
import 'bootstrap-sass';
import 'bootstrap-notify';
import 'angular';
import 'angular-ui-router';
import Clipboard from 'clipboard';
import JSONbig from 'json-bigint';
import copyToClipboard from 'copy-to-clipboard';
import hljs from 'highlight.js/lib/core';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import xml from 'highlight.js/lib/languages/xml';

hljs.registerLanguage('javascript', javascript);
hljs.registerLanguage('json', json);
hljs.registerLanguage('xml', xml);

window.Clipboard = Clipboard;
window.JSONbig = JSONbig;
window.copyToClipboard = copyToClipboard;
window.hljs = hljs;
