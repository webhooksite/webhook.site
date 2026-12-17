import $ from 'jquery';

// Must run before Bootstrap and AngularJS are imported, which look for a global jQuery
window.$ = window.jQuery = $;
