const form = document.getElementById('review-form');

if (form) {
    const submitButton = document.getElementById('submit-review');
    const message = document.getElementById('review-message');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        submitButton.disabled = true;
        message.textContent = 'Submitting your review…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            message.textContent = data.message || 'Unable to submit your review.';
            message.classList.toggle('success-message', response.ok && data.success);
            message.classList.toggle('error-message', !response.ok || !data.success);

            if (response.ok && data.success) {
                form.reset();
                window.setTimeout(() => window.location.reload(), 700);
            }
        } catch (error) {
            message.textContent = 'Unable to connect to the server. Please try again.';
            message.classList.add('error-message');
        } finally {
            submitButton.disabled = false;
        }
    });
}

// Keep review lists compact by showing only three reviews at a time.
function addReviewPagination(reviewList, label) {
    if (!reviewList) return;

    const reviews = Array.from(reviewList.children);
    const pageSize = 3;
    if (reviews.length <= pageSize) return;

    const controls = document.createElement('nav');
    controls.className = 'review-pagination';
    controls.setAttribute('aria-label', label);

    const previousButton = document.createElement('button');
    previousButton.className = 'pagination-button';
    previousButton.type = 'button';
    previousButton.textContent = 'Previous';

    const pageStatus = document.createElement('span');
    pageStatus.className = 'pagination-status';
    pageStatus.setAttribute('aria-live', 'polite');

    const nextButton = document.createElement('button');
    nextButton.className = 'pagination-button';
    nextButton.type = 'button';
    nextButton.textContent = 'Next 3';

    controls.append(previousButton, pageStatus, nextButton);
    reviewList.after(controls);

    let page = 0;
    const renderPage = () => {
        const first = page * pageSize;
        reviews.forEach((review, index) => {
            review.hidden = index < first || index >= first + pageSize;
        });
        previousButton.disabled = page === 0;
        nextButton.disabled = first + pageSize >= reviews.length;
        pageStatus.textContent = `${first + 1}–${Math.min(first + pageSize, reviews.length)} of ${reviews.length}`;
    };

    previousButton.addEventListener('click', () => {
        if (page > 0) {
            page -= 1;
            renderPage();
        }
    });
    nextButton.addEventListener('click', () => {
        if ((page + 1) * pageSize < reviews.length) {
            page += 1;
            renderPage();
        }
    });
    renderPage();
}

addReviewPagination(document.getElementById('student-review-list'), 'Your review pages');
const teacherReviewSection = document.querySelector('[aria-labelledby="teacher-reviews-heading"]');
addReviewPagination(teacherReviewSection?.querySelector('.review-list'), 'Reviews about you pages');
