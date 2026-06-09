/**
 * Simple Tooltips — tooltip.js
 *
 * Responsibilities:
 *  1. Show / hide each .sst-tooltip by toggling .is-visible on pointer and
 *     keyboard (focus) events — the CSS does all actual positioning.
 *  2. Keep aria-hidden in sync with visibility so assistive technologies
 *     receive the tooltip content only when it is shown.
 *
 * No dependencies. Loaded deferred, runs after DOMContentLoaded.
 */

( function () {
  'use strict';

  /**
   * Shows a tooltip.
   *
   * @param {HTMLElement} tooltip
   */
  function show( tooltip ) {
    tooltip.classList.add( 'is-visible' );
    tooltip.setAttribute( 'aria-hidden', 'false' );
  }

  /**
   * Hides a tooltip.
   *
   * @param {HTMLElement} tooltip
   */
  function hide( tooltip ) {
    tooltip.classList.remove( 'is-visible' );
    tooltip.setAttribute( 'aria-hidden', 'true' );
  }

  /**
   * Initialises event listeners for every trigger on the page.
   */
  function init() {
    /** @type {NodeListOf<HTMLElement>} */
    const triggers = document.querySelectorAll( '.sst-trigger' );

    triggers.forEach( function ( trigger ) {
      /** @type {HTMLElement|null} */
      const tooltip = trigger.querySelector( '.sst-tooltip' );

      if ( ! tooltip ) {
        return;
      }

      // Pointer events.
      trigger.addEventListener( 'pointerenter', function () { show( tooltip ); } );
      trigger.addEventListener( 'pointerleave', function () { hide( tooltip ); } );

      // Keyboard / focus events (for non-pointer users).
      trigger.addEventListener( 'focusin',  function () { show( tooltip ); } );
      trigger.addEventListener( 'focusout', function () { hide( tooltip ); } );

      // Allow Escape key to dismiss a keyboard-focused tooltip.
      trigger.addEventListener( 'keydown', function ( event ) {
        if ( event.key === 'Escape' ) {
          hide( tooltip );
          trigger.blur();
        }
      } );
    } );
  }

  // Run after the DOM is ready (script is deferred, but guard defensively).
  if ( document.readyState === 'loading' ) {
    document.addEventListener( 'DOMContentLoaded', init );
  } else {
    init();
  }

}() );
