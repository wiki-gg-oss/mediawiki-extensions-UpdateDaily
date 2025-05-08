<?php
namespace MediaWiki\Extension\UpdateDaily;

use DateTime;
use MediaWiki\Config\Config;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Parser\StripState;
use MediaWiki\Title\Title;
use MediaWiki\Utils\MWTimestamp;

class Handler implements
	\MediaWiki\Hook\GetDoubleUnderscoreIDsHook,
	\MediaWiki\Hook\ParserAfterParseHook
{
	public function __construct(
		private readonly Config $config
	) { }

	/**
	 * @param array &$doubleUnderscoreIDs
	 */
	public function onGetDoubleUnderscoreIDs( &$doubleUnderscoreIDs ) {
		$doubleUnderscoreIDs[] = 'updatedaily';
	}

	/**
	 * @param Parser $parser
	 * @param string &$text Text being parsed
	 * @param StripState $stripState StripState used
	 * @return bool|void True or no return value to continue or false to abort
	 */
	public function onParserAfterParse( $parser, &$text, $stripState ) {
		$pOut = $parser->getOutput();
		if ( !$parser->getPage() || $pOut->getPageProperty( 'updatedaily' ) === null ) {
			return;
		}

		$title = Title::castFromPageReference( $parser->getPage() );
		if ( $this->config->get( 'UpdateDailyAllowOnlyMainPages' ) && !$title->isMainPage() ) {
			return;
		}

		$this->setCacheTtl( $parser, 'next day midnight' );
	}

	private function setCacheTtl( Parser $parser, string $dateModifier ): void {
		$minTtl = 15;
		$staggerMax = 15;

		$tsNow = MWTimestamp::getLocalInstance( $parser->getOptions()->getTimestamp() );
		$tsNowUnix = (int)$tsNow->getTimestamp( TS_UNIX );
	
		$ttlDate = new DateTime( "@$tsNowUnix" );
		$ttlDate->setTimezone( $tsNow->getTimezone() );
		$ttlDate->modify( $dateModifier );
		$tsTtlUnix = (int)$ttlDate->format( 'U' );
	
		$ttl = $tsTtlUnix - $tsNowUnix + $minTtl;
		// Fudge the TTL a little to reduce likelihood of multiple pages being re-rendered at the same time
		$ttl += ( $tsNowUnix % $staggerMax );
	
		$parser->getOutput()->updateCacheExpiry( $ttl );
	}
}
