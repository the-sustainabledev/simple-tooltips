/**
 * Simple Tooltips — editor-plugin.js
 *
 * Registers a TinyMCE plugin that adds a "Tooltip" button to the WYSIWYG
 * toolbar. Clicking it opens a native TinyMCE dialog where the user can:
 *  - See any text they had selected pre-filled as the trigger text.
 *  - Type the tooltip content.
 *  - Click Insert to wrap everything in [simple_tooltip content="..."]...[/simple_tooltip].
 */

( function () {
  'use strict';

  tinymce.PluginManager.add( 'susty_simple_tooltips', function ( editor ) {

    /**
     * Opens the Insert Tooltip dialog.
     */
    function openDialog() {
      // Capture selected text at the moment the button is clicked.
      var selectedText = editor.selection.getContent( { format: 'text' } );

      editor.windowManager.open( {
        title: 'Insert Tooltip',
        body: [
          {
            type:  'textbox',
            name:  'trigger',
            label: 'Trigger text',
            value: selectedText,
            tooltip: 'The visible text the user hovers over.'
          },
          {
            type:  'textbox',
            name:  'content',
            label: 'Tooltip content',
            value: '',
            tooltip: 'The text shown inside the tooltip bubble.'
          }
        ],
        onsubmit: function ( event ) {
          var trigger = tinymce.trim( event.data.trigger );
          var content = tinymce.trim( event.data.content );

          // Require both fields before inserting.
          if ( ! trigger || ! content ) {
            editor.windowManager.alert(
              'Please fill in both the trigger text and the tooltip content.'
            );
            return false; // Keep dialog open.
          }

          var shortcode = '[simple_tooltip content="' +
            content.replace( /"/g, '&quot;' ) +
            '"]' + trigger + '[/simple_tooltip]';

          // Replace the current selection (or insert at cursor) with the shortcode.
          editor.selection.setContent( shortcode );
          editor.nodeChanged(); // Notify WP the content has changed.
        }
      } );
    }

    // Register the toolbar button.
    editor.addButton( 'susty_simple_tooltips', {
      text:    'Tooltip',
      icon:    false,
      tooltip: 'Insert Tooltip',
      onclick: openDialog
    } );

  } );

}() );
