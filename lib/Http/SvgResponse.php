<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Http;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Response;

/** Antwortet ein gerendertes SVG mit dem korrekten Content-Type. */
final class SvgResponse extends Response {
    public function __construct(private string $svg, int $status = Http::STATUS_OK, array $headers = []) {
        parent::__construct($status, $headers);
        $this->addHeader('Content-Type', 'image/svg+xml; charset=utf-8');
    }

    public function render(): string {
        return $this->svg;
    }
}
