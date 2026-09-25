// resources/js/features/signup/school-search.js
// Live school search on the signup "Choose your school" screen.
// Without JavaScript the same form submits and the page shows results.

import $ from 'jquery';

const DELAY_MS = 300;

export function initSchoolSearch() {
    const $form = $('form[data-teos-school-search]');

    if ($form.length === 0) {
        return;
    }

    const $results = $('[data-teos-school-results]');
    const template = $('[data-teos-school-row-template]')[0];
    const $addLink = $('[data-teos-add-school]');
    let timer = null;
    let request = null;

    const render = (schools) => {
        $results.empty();

        if (schools.length === 0) {
            $results.append($('<p class="text-muted"></p>').text($form.data('msgNone')));

            return;
        }

        schools.forEach((school) => {
            const $row = $(template.content.cloneNode(true));
            $row.find('[data-field="url"]').attr('href', school.url);
            $row.find('[data-field="name"]').text(school.name);
            $row.find('[data-field="sub_county"]').text(school.sub_county || '');
            $row.find('[data-field="colleagues"]').text(school.colleagues);
            $results.append($row);
        });
    };

    const updateAddLink = (county, q) => {
        const url = new URL($addLink.attr('href'), window.location.origin);
        url.search = new URLSearchParams(Object.fromEntries(Object.entries({ county, name: q }).filter(([, v]) => v))).toString();
        $addLink.attr('href', url.toString());
    };

    const search = () => {
        const county = $form.find('[name="county"]').val();
        const q = String($form.find('[name="q"]').val() || '').trim();

        updateAddLink(county, q);

        if (!county || q.length < 2) {
            $results.empty();

            return;
        }

        if (request) {
            request.abort();
        }

        $results.html($('<p class="text-muted"></p>').text($form.data('msgSearching')));

        request = $.ajax({
            url: $form.data('searchUrl'),
            data: { county, q },
            dataType: 'json',
            headers: { Accept: 'application/json' },
            timeout: 15000,
        })
            .done((response) => render(response.results || []))
            .fail((xhr) => {
                if (xhr.statusText === 'abort') {
                    return;
                }

                if (xhr.responseJSON && xhr.responseJSON.redirect) {
                    window.location.assign(xhr.responseJSON.redirect);

                    return;
                }

                // Connection problem: fall back to a normal search that reloads the page.
                $form[0].submit();
            });
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(search, DELAY_MS);
    };

    $form.on('input', '[name="q"]', schedule);
    $form.on('change', '[name="county"]', () => {
        $('[data-teos-own-county]').val($form.find('[name="county"]').val());
        search();
    });
    $form.on('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        search();
    });
}
