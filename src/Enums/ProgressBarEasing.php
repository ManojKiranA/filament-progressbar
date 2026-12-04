<?php

namespace ManojKiran\FilamentProgressbar\Enums;

/**
 * Easing formulas bundled with shifty, the tween engine used by progressbar.js.
 */
enum ProgressBarEasing: string
{
    case Linear = 'linear';
    case EaseFrom = 'easeFrom';
    case EaseTo = 'easeTo';
    case EaseFromTo = 'easeFromTo';
    case EaseInQuad = 'easeInQuad';
    case EaseOutQuad = 'easeOutQuad';
    case EaseInOutQuad = 'easeInOutQuad';
    case EaseInCubic = 'easeInCubic';
    case EaseOutCubic = 'easeOutCubic';
    case EaseInOutCubic = 'easeInOutCubic';
    case EaseInQuart = 'easeInQuart';
    case EaseOutQuart = 'easeOutQuart';
    case EaseInOutQuart = 'easeInOutQuart';
    case EaseInQuint = 'easeInQuint';
    case EaseOutQuint = 'easeOutQuint';
    case EaseInOutQuint = 'easeInOutQuint';
    case EaseInSine = 'easeInSine';
    case EaseOutSine = 'easeOutSine';
    case EaseInOutSine = 'easeInOutSine';
    case EaseInExpo = 'easeInExpo';
    case EaseOutExpo = 'easeOutExpo';
    case EaseInOutExpo = 'easeInOutExpo';
    case EaseInCirc = 'easeInCirc';
    case EaseOutCirc = 'easeOutCirc';
    case EaseInOutCirc = 'easeInOutCirc';
    case EaseInBack = 'easeInBack';
    case EaseOutBack = 'easeOutBack';
    case EaseInOutBack = 'easeInOutBack';
    case EaseOutBounce = 'easeOutBounce';
    case Bounce = 'bounce';
    case BouncePast = 'bouncePast';
    case Elastic = 'elastic';
    case SwingFrom = 'swingFrom';
    case SwingTo = 'swingTo';
    case SwingFromTo = 'swingFromTo';
}
