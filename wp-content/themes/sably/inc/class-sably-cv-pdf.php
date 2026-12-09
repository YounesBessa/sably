<?php
/**
 * PDF layout of a CV (FPDF subclass), used by sably_create_cv().
 *
 * @package sably
 */

/**
 * CV PDF: section headings, titles, subtitles and descriptions in the FPDF core fonts.
 */
class Sably_CV_PDF extends FPDF {
	/**
	 * Section heading (blue, underlined).
	 *
	 * @param string $text Heading text (UTF-8).
	 */
	public function TitreSection( $text ) {
		$this->Ln( 2 );
		$this->SetFont( 'Arial', 'B', 18 );
		$this->SetTextColor( 41, 128, 185 );
		$this->Cell( 0, 8, sably_pdf_text( $text ), 'B', 1, 'L' );
		$this->SetTextColor( 0, 0, 0 );
		$this->Ln( 4 );
	}

	/**
	 * Bold entry title.
	 *
	 * @param string $txt Text (UTF-8).
	 */
	public function titleContent( $txt ) {
		$this->SetFont( 'Arial', 'B', 13 );
		$this->MultiCell( 0, 6, sably_pdf_text( $txt ) );
		$this->Ln( 1 );
	}

	/**
	 * Italic subtitle (place, dates).
	 *
	 * @param string $txt Text (UTF-8).
	 */
	public function subtitleContent( $txt ) {
		$this->SetFont( 'Arial', 'I', 11 );
		$this->MultiCell( 0, 5, sably_pdf_text( $txt ) );
		$this->Ln( 1 );
	}

	/**
	 * Regular description paragraph.
	 *
	 * @param string $txt Text (UTF-8).
	 */
	public function descriptionContent( $txt ) {
		$this->SetFont( 'Arial', '', 11 );
		$this->MultiCell( 0, 5, sably_pdf_text( $txt ) );
		$this->Ln( 2 );
	}
}
