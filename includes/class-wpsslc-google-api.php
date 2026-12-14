<?php
/**
 * WPSSLC_Google_API class.
 *
 * @package contactsheets-lite
 */

/**
 * WPSSLC_Google_API class.
 *
 * @since 1.0.0
 */
abstract class WPSSLC_Google_API {
	/**
	 * Get meta vlaue.
	 *
	 * @param object $key plugin meta key.
	 * @param string $type boolean value.
	 */
	public static function wpsslc_option( $key = '', $type = '' ) {
		if ( is_multisite() ) {
			$value = get_site_option( $key, $type );
		} else {
			$value = get_option( $key, $type );
		}
		return $value;
	}
	/**
	 * Update meta value.
	 *
	 * @param object $key plugin meta key.
	 * @param string $value plugin meta value.
	 */
	public static function wpsslc_update_option( $key = '', $value = '' ) {
		if ( is_multisite() ) {
			update_site_option( $key, $value );
		} else {
			update_option( $key, $value );
		}
	}
	/**
	 * Retrieve the list of sheets from the Google Spreadsheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param string $spreadsheetid Spreadsheet id.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_sheets( $service, $spreadsheetid ) {
		return $service->spreadsheets->get( $spreadsheetid );
	}
	/**
	 * Create New Spreadsheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param object $requestbody Google_Service_Sheets_Spreadsheet object.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function create_spreadsheet( $service, $requestbody ) {
		return $service->spreadsheets->create( $requestbody );
	}
	/**
	 * Stop a cell value from being evaluated as a formula by Google Sheets.
	 *
	 * Rows are written with valueInputOption=USER_ENTERED, so text starting with = + - @ is parsed
	 * the way it would be if typed into the sheet. Form visitors control the submitted values; a
	 * leading apostrophe makes Sheets store such a value as plain text (the apostrophe is not shown
	 * and is not returned when the cell is read back).
	 *
	 * @param mixed $value Cell value.
	 * @return mixed
	 */
	public static function wpsslc_escape_cell( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return $value;
		}
		// Look past leading whitespace, control and invisible characters.
		$wpsslc_text = preg_replace( '/^[\p{Z}\p{C}]+/u', '', $value );
		if ( null === $wpsslc_text ) {
			$wpsslc_text = ltrim( $value ); // Not valid UTF-8.
		}
		if ( ! preg_match( '/^(?:[=+\-@]|\xEF\xBC\x9D|\xEF\xBC\x8B|\xEF\xBC\x8D|\xEF\xBC\xA0)/', $wpsslc_text ) ) {
			return $value;
		}
		// Signed numbers and amounts ("-5", "+12.50", "-$1,200.00", "-5%") hold nothing to evaluate;
		// leave them alone so they stay numeric in the sheet.
		if ( is_numeric( $wpsslc_text ) || preg_match( '/^[+\-]\p{Sc}?\d[\d.,]*(?:\s?(?:\p{Sc}|%))?$/u', $wpsslc_text ) ) {
			return $value;
		}
		return "'" . $value;
	}
	/**
	 * Apply wpsslc_escape_cell() to every cell of a rows array.
	 *
	 * @param array $values Rows of cells.
	 * @return array
	 */
	public static function wpsslc_escape_values( $values ) {
		if ( ! is_array( $values ) ) {
			return self::wpsslc_escape_cell( $values );
		}
		foreach ( $values as $wpsslc_key => $wpsslc_item ) {
			$values[ $wpsslc_key ] = self::wpsslc_escape_values( $wpsslc_item );
		}
		return $values;
	}
	/**
	 * Escape the cells of a ValueRange before it is sent, unless the write is RAW (stored
	 * literally by Sheets, so nothing is evaluated and an apostrophe would show up in the cell).
	 *
	 * @param mixed $valuerange  Google_Service_Sheets_ValueRange.
	 * @param mixed $inputoption valueInputOption of the request.
	 * @return mixed
	 */
	private static function wpsslc_escape_valuerange( $valuerange, $inputoption ) {
		if ( 'RAW' === strtoupper( (string) $inputoption ) ) {
			return $valuerange;
		}
		if ( is_object( $valuerange ) && method_exists( $valuerange, 'getValues' ) && method_exists( $valuerange, 'setValues' ) ) {
			$wpsslc_values = $valuerange->getValues();
			if ( is_array( $wpsslc_values ) ) {
				$valuerange->setValues( self::wpsslc_escape_values( $wpsslc_values ) );
			}
		}
		return $valuerange;
	}
	/**
	 * Append new entry to google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,range,requestbody,params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function append_entry( $service, $param ) {
		$param['requestbody'] = self::wpsslc_escape_valuerange( $param['requestbody'], isset( $param['params']['valueInputOption'] ) ? $param['params']['valueInputOption'] : '' );
		return $service->spreadsheets_values->append( $param['spreadsheetid'], $param['range'], $param['requestbody'], $param['params'] );
	}
	/**
	 * Update entry to google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,range,requestbody,params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function update_entry( $service, $param ) {
		$param['requestbody'] = self::wpsslc_escape_valuerange( $param['requestbody'], isset( $param['params']['valueInputOption'] ) ? $param['params']['valueInputOption'] : '' );
		return $service->spreadsheets_values->update( $param['spreadsheetid'], $param['range'], $param['requestbody'], $param['params'] );
	}
	/**
	 * Update entry to google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function batchupdate( $service, $param ) {
		return $service->spreadsheets->batchUpdate( $param['spreadsheetid'], $param['requestbody'] );
	}
	/**
	 * Get rows from google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,sheetname.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_values( $service, $param ) {
		return $service->spreadsheets_values->get( $param['spreadsheetid'], $param['sheetname'] );
	}
	/**
	 * Clear google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,sheetname.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function clearsheet( $service, $param ) {
		return $service->spreadsheets_values->clear( $param['spreadsheetid'], $param['sheetname'], $param['requestbody'] );
	}
}
