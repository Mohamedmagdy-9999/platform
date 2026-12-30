/* Drag and drop editor: GrapesJS plus pages, theme and saving. */
(function () {
    var S = window.STUDIO;
    var pages = S.pages;
    var current = 0;
    var dirty = false;
    var loading = false;

    var $ = function (id) { return document.getElementById(id); };

    var editor = grapesjs.init({
        container: '#gjs',
        height: '100%',
        fromElement: false,
        storageManager: false,
        canvas: { styles: S.canvasStyles },
        deviceManager: {
            devices: [
                { id: 'desktop', name: 'Desktop', width: '' },
                { id: 'tablet', name: 'Tablet', width: '768px', widthMedia: '992px' },
                { id: 'mobile', name: 'Mobile', width: '375px', widthMedia: '600px' }
            ]
        },
        assetManager: {
            upload: S.urls.upload,
            uploadName: 'files',
            multiUpload: true,
            headers: { 'X-CSRF-TOKEN': S.csrf, 'Accept': 'application/json' },
            assets: S.images
        }
    });
    window.studioBlocks(editor, S.uiLocale, S.locale);

    function themeCss() {
        var t = S.theme;
        return ':root{--primary:' + t.primary + ';--accent:' + t.accent + ';--bg:' + t.bg + ';--text:' + t.text +
            ";--font:'" + t.font + "';--heading:'" + t.heading_font + "'}";
    }

    function applyTheme() {
        var doc = editor.Canvas.getDocument();
        if (!doc) return;
        doc.documentElement.dir = S.locale === 'ar' ? 'rtl' : 'ltr';
        doc.documentElement.lang = S.locale;
        var style = doc.getElementById('studio-theme');
        if (!style) {
            style = doc.createElement('style');
            style.id = 'studio-theme';
            doc.head.appendChild(style);
        }
        style.textContent = themeCss();
    }

    function status(text) { $('edStatus').textContent = text; }

    function request(method, url, data) {
        return fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': S.csrf },
            body: data ? JSON.stringify(data) : undefined
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) {
                if (!response.ok) {
                    var errors = json.errors ? Object.keys(json.errors).map(function (k) { return json.errors[k][0]; }).join('\n') : json.message;
                    throw new Error(errors || S.text.save_failed);
                }
                return json;
            });
        });
    }

    function fail(error) {
        status(S.text.save_failed);
        window.alert(error.message);
        throw error;
    }

    function pageUrl(page) { return S.urls.page.replace('__id__', page.id); }

    function list() {
        var select = $('edPages');
        select.innerHTML = '';
        pages.forEach(function (page, index) {
            var option = new Option(page.title, index);
            option.selected = index === current;
            select.add(option);
        });
        $('edDelete').disabled = !!pages[current].is_home;
    }

    function open(index) {
        current = index;
        loading = true;
        editor.setComponents(pages[index].html || '');
        editor.setStyle(pages[index].css || '');
        editor.UndoManager.clear();
        list();
        setTimeout(function () { loading = false; dirty = false; applyTheme(); }, 100);
    }

    // The body wrapper is not stored: its own styles are moved to "body"
    function read() {
        var html = editor.getHtml();
        var css = editor.getCss();
        var wrapper = html.match(/^<body([^>]*)>/);
        if (wrapper) {
            var id = wrapper[1].match(/id="([^"]+)"/);
            if (id) css = css.split('#' + id[1]).join('body');
            html = html.replace(/^<body[^>]*>/, '').replace(/<\/body>\s*$/, '');
        }
        return { html: html, css: css };
    }

    function save() {
        var page = pages[current];
        var data = read();
        status(S.text.saving);
        dirty = false;
        return request('PUT', pageUrl(page), data).then(function () {
            page.html = data.html;
            page.css = data.css;
            status(S.text.saved);
        }).catch(function (error) {
            dirty = true;
            return fail(error);
        });
    }

    function ask(title, slug, slugLocked) {
        var name = window.prompt(S.text.page_name, title);
        if (!name) return null;
        if (slugLocked) return { title: name, slug: slug };
        var suggested = slug || name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'page-' + (pages.length + 1);
        var address = window.prompt(S.text.page_address, suggested);
        return address ? { title: name, slug: address } : null;
    }

    $('edPages').addEventListener('change', function () {
        var index = Number(this.value);
        (dirty ? save() : Promise.resolve()).then(function () { open(index); }, list);
    });

    $('edAdd').addEventListener('click', function () {
        var data = ask('', '');
        if (!data) return;
        (dirty ? save() : Promise.resolve()).then(function () {
            return request('POST', S.urls.pages, data).then(function (json) {
                pages.push(json.data);
                open(pages.length - 1);
            }).catch(fail);
        });
    });

    $('edRename').addEventListener('click', function () {
        var page = pages[current];
        var data = ask(page.title, page.slug, page.is_home);
        if (!data) return;
        request('PUT', pageUrl(page), data).then(function () {
            page.title = data.title;
            page.slug = data.slug;
            list();
        }).catch(fail);
    });

    $('edDelete').addEventListener('click', function () {
        if (!window.confirm(S.text.delete_page)) return;
        request('DELETE', pageUrl(pages[current])).then(function () {
            // Template pages are identified by position, so the list is read again
            dirty = false;
            window.location.reload();
        }).catch(fail);
    });

    $('edSave').addEventListener('click', function () { save(); });

    $('edPreview').addEventListener('click', function (event) {
        event.preventDefault();
        var tab = window.open('', '_blank');
        save().then(function () { tab.location = S.urls.preview + '/' + pages[current].slug; }, function () { tab.close(); });
    });

    var publish = $('edPublishForm');
    if (publish) {
        publish.addEventListener('submit', function (event) {
            event.preventDefault();
            save().then(function () { publish.submit(); });
        });
    }

    var dialog = $('edThemeDialog');
    $('edTheme').addEventListener('click', function () { dialog.showModal(); });
    dialog.addEventListener('input', function (event) {
        var key = event.target.getAttribute('data-theme');
        if (key) {
            S.theme[key] = event.target.value;
            applyTheme();
        }
    });
    $('edThemeSave').addEventListener('click', function () {
        request('PUT', S.urls.theme, S.theme).then(function () { dialog.close(); status(S.text.saved); }).catch(fail);
    });

    window.addEventListener('beforeunload', function (event) {
        if (dirty) {
            event.preventDefault();
            event.returnValue = S.text.unsaved;
        }
    });

    editor.on('load', function () {
        editor.on('canvas:frame:load', applyTheme);
        // Start on the blocks, and offer the platform's fonts in the style panel
        var blocks = editor.Panels.getButton('views', 'open-blocks');
        if (blocks) blocks.set('active', true);
        var family = editor.StyleManager.getProperty('typography', 'font-family');
        if (family) {
            family.set('options', S.fonts.map(function (font) { return { id: "'" + font + "', sans-serif", label: font }; }));
        }
        var wanted = new URLSearchParams(window.location.search).get('page');
        open(Math.max(0, pages.map(function (p) { return p.slug; }).indexOf(wanted)));
        editor.on('update', function () {
            if (!loading) {
                dirty = true;
                status('');
            }
        });
    });
})();
