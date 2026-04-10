import './styles/app.css';

document.addEventListener('DOMContentLoaded', () => {
    initRatingStars();
});

function initRatingStars() {
    const ratingContainers = document.querySelectorAll('.rating-stars');

    ratingContainers.forEach(container => {
        const commentId = container.dataset.commentId;
        const stars = container.querySelectorAll('.star-btn');

        stars.forEach((star, index) => {
            star.addEventListener('mouseenter', () => {
                highlightStars(stars, index);
            });

            star.addEventListener('mouseleave', () => {
                resetStars(stars);
            });

            star.addEventListener('click', () => {
                const value = star.dataset.value;
                submitRating(commentId, value, stars, container);
            });
        });
    });
}

function highlightStars(stars, upToIndex) {
    stars.forEach((star, i) => {
        star.style.color = i <= upToIndex ? '#f59e0b' : '#d1d5db';
    });
}

function resetStars(stars) {
    stars.forEach(star => {
        if (star.classList.contains('rated')) {
            star.style.color = '#f59e0b';
        } else {
            star.style.color = '#d1d5db';
        }
    });
}

function submitRating(commentId, value, stars, container) {
    const formData = new FormData();
    formData.append('value', value);

    fetch(`/comment/${commentId}/rate`, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(data => { throw new Error(data.error || 'Rating failed'); });
        }
        return response.json();
    })
    .then(data => {
        // Update the average display
        const avgDisplay = document.querySelector(`.rating-avg[data-comment-id="${commentId}"]`);
        if (avgDisplay) {
            avgDisplay.textContent = data.average > 0 ? data.average : '-';
        }

        // Update count
        const countDisplay = container.closest('.comment-footer').querySelector('.rating-count');
        if (countDisplay) {
            const s = data.count !== 1 ? 's' : '';
            countDisplay.textContent = `(${data.count} rating${s})`;
        }

        // Mark rated stars
        stars.forEach((star, i) => {
            if (i < value) {
                star.classList.add('rated');
                star.style.color = '#f59e0b';
            } else {
                star.classList.remove('rated');
                star.style.color = '#d1d5db';
            }
        });

        // Brief animation
        container.style.transform = 'scale(1.05)';
        setTimeout(() => { container.style.transform = 'scale(1)'; }, 150);
    })
    .catch(error => {
        alert(error.message);
    });
}
