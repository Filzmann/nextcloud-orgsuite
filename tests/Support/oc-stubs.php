<?php

declare(strict_types=1);

namespace OC {
    if (!class_exists(CapabilitiesManager::class)) {
        class CapabilitiesManager {
            public function registerCapability(callable $callable): void {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
        }
    }
}
