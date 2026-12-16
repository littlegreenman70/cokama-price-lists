# Extension hooks

Cokama Price Lists exposes these generic hooks so add-ons can extend the editor, importer and renderer without changing the free plugin.

## Item editor

- `do_action( 'cokama_pl_item_fields', $base, $item )`  
  Fires inside each item card in the list editor. `$base` is the posted field name prefix (for example `cokama_pl_items[0]`) and `$item` is the saved item array. Add-ons print their own inputs using the same prefix.

## Item data

- `apply_filters( 'cokama_pl_item_data', $clean, $item )`  
  Filters one sanitized item on save. `$clean` contains the core fields; `$item` is the raw posted row. Add-ons sanitize and attach their extra fields and return the array.

## Import

- `apply_filters( 'cokama_pl_import_accept', '.csv,text/csv' )`  
  Filter the file picker `accept` value on the import form.
- `apply_filters( 'cokama_pl_import_max_bytes', 1048576 )`  
  Filter the maximum upload size in bytes. The error message reports the limit in whole megabytes.
- `apply_filters( 'cokama_pl_import_preview', null, $bytes, $name, $id )`  
  Handle an uploaded import file before the built-in CSV reader. Return a preview array with keys `ok`, `error`, `rows` and `data`, or `null` to let the CSV reader run.

## Front-end rendering

- `apply_filters( 'cokama_pl_shortcode_defaults', $defaults )`  
  Filter the shortcode defaults so add-ons can accept extra shortcode attributes.
- `apply_filters( 'cokama_pl_layouts', $layouts )`  
  Register additional layout ids and labels alongside the built-in Menu and Cards layouts.
- `apply_filters( 'cokama_pl_rendered', $html, $id, $overrides, $data )`  
  Filter or replace the rendered price list HTML. The fourth argument is the sanitized list data.
