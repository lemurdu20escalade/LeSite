<?php
/**
 * Animated version of the hero's original Le Mur wordmark.
 *
 * @package Lemur
 */

declare(strict_types=1);
?>

<div class="home-hero__title home-hero__title--interactive" data-hero-wordmark>
    <h1 id="home-hero-title" class="home-hero__wordmark-heading">
        <span class="sr-only"><?php echo esc_html($args['name']); ?></span>
        <svg class="home-hero__wordmark" xmlns="http://www.w3.org/2000/svg" viewBox="24 28 525 115" aria-hidden="true" focusable="false">
            <path d="M29 33H57V104H95V127H29Z"/>
            <path d="M104 33H173V55H132V68H166V90H132V105H173V127H104Z"/>
            <path d="M210 33H238L262 75L286 33H313V127H286V77L271 109H252L237 77V127H210Z"/>
            <path d="M328 33H355V88C355 100 359 105 369 105C379 105 383 100 383 88V33H410V87C410 113 397 128 369 128C341 128 328 113 328 87Z"/>
            <clipPath id="home-hero-ear-reveal">
                <rect x="405" y="-24" width="110" height="62"/>
            </clipPath>
            <g data-wordmark-ears clip-path="url(#home-hero-ear-reveal)" fill-rule="evenodd">
                <g data-wordmark-ear="438" transform="translate(0 36)">
                    <path d="M420 5.5C430 5.8 440 11.5 446 20.5C450.4 26.8 452 33.6 455 39H428C425.5 35 424 28 424 20.8C424 13.5 422.4 8 420 5.5Z M426.8 12.2C433.3 14.8 439.2 21.3 442.4 27.1C444 30.1 445 33 445 36.2C439.2 35.5 432.8 31.7 429.4 25.8C426.8 21.2 426 16.8 426.8 12.2Z"/>
                </g>
                <g data-wordmark-ear="477" transform="translate(0 36)">
                    <path d="M490.8 6.5C481.4 7.4 473.8 13.5 468.8 21.1C464.7 27.1 463.8 33.4 460.8 39H484C488.7 34.3 490.1 27.6 490.1 21.1C490.1 14.4 489.6 9.5 490.8 6.5Z M486.7 13.3C482.3 15.5 477.6 20.5 474.7 26.3C473 29.8 472.2 33.2 472 36.7C477.3 35.9 482.6 31.4 485 26.6C487.1 22.4 487.5 17.4 486.7 13.3Z"/>
                </g>
            </g>
            <path fill-rule="evenodd" d="M424 33H466C490 33 502 45 502 65C502 78 495 88 483 92L497 110L482 126C473 120 463 108 453 97H451V127H424ZM451 54V76H464C472 76 477 72 477 65C477 58 472 54 464 54Z"/>
            <g data-wordmark-tail>
                <path data-wordmark-band="498 124" d="M501 114C503 115 505 116 508 117L500 135C496 134 492 132 489 130Z"/>
                <path data-wordmark-band="516 128" d="M512 118C514 118.5 516 118.5 518 118L522 137C518 138 513 138 509 137Z"/>
                <path data-wordmark-band="534 123" d="M524 117C530 115 533 110 537 111C542 111 545 116 542 122C540 127 535 132 529 134Z"/>
            </g>
        </svg>
    </h1>
    <button
        class="home-hero__wordmark-trigger"
        type="button"
        data-wordmark-trigger
        aria-label="<?php esc_attr_e('Animer le logo du Mur', 'lemur'); ?>"
        hidden
    ></button>
</div>
