<?php
/**
 * Copyright (c) Yuriy Boyko <info@yuriy-boyko.com>
 * Licensed under the Open Software License version 3.0
 */
declare(strict_types=1);

namespace MageOS\CustomerCustomAttributes\Test\Magento\Model\Checkout;

use MageOS\CustomerCustomAttributes\Model\Checkout\CheckoutSections;
use MageOS\CustomerCustomAttributes\Model\Checkout\CheckoutSectionsSourceInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

class CheckoutSectionsTest extends TestCase
{
    /**
     * @param array<string,mixed> $sources
     */
    private function sections(?string $area, bool $companionOn, array $sources = []): CheckoutSections
    {
        $state = $this->createStub(State::class);
        $area === null
            ? $state->method('getAreaCode')->willThrowException(new LocalizedException(__('Area code is not set')))
            : $state->method('getAreaCode')->willReturn($area);
        $modules = $this->createStub(ModuleManager::class);
        $modules->method('isEnabled')->willReturnCallback(
            static fn (string $module): bool => $module === 'MageOS_CustomerCustomAttributesHyvaCheckout' && $companionOn
        );
        return new CheckoutSections($state, $modules, $sources);
    }

    private function source(bool $hasSections): CheckoutSectionsSourceInterface
    {
        $source = $this->createStub(CheckoutSectionsSourceInterface::class);
        $source->method('hasSections')->willReturn($hasSections);
        return $source;
    }

    private function quote(): Quote
    {
        return (new \ReflectionClass(Quote::class))->newInstanceWithoutConstructor();
    }

    public function testValuesCanBeOnTheCartInTheStorefrontWithTheCompanion(): void
    {
        self::assertTrue($this->sections(Area::AREA_FRONTEND, true)->mayHaveValues($this->quote()));
        self::assertFalse($this->sections(Area::AREA_FRONTEND, false)->mayHaveValues($this->quote()), 'no companion');
        foreach ([Area::AREA_ADMINHTML, Area::AREA_WEBAPI_REST, 'graphql', null] as $area) {
            self::assertFalse($this->sections($area, true)->mayHaveValues($this->quote()), (string) $area);
        }
    }

    public function testTheEnabledCompanionAloneDoesNotMakeItAnOrderOfTheSections(): void
    {
        // PayPal Express, or a website with the Luma checkout: storefront, companion enabled, not placed by Hyvä Checkout
        self::assertFalse($this->sections(Area::AREA_FRONTEND, true)->isPlacedFromSections($this->quote()));
        self::assertFalse($this->sections(Area::AREA_FRONTEND, true, ['hyva' => $this->source(false)])->isPlacedFromSections($this->quote()));
        self::assertTrue($this->sections(Area::AREA_FRONTEND, true, ['hyva' => $this->source(true)])->isPlacedFromSections($this->quote()));
    }

    public function testAnotherCheckoutDecidesForItsOrders(): void
    {
        $with = $this->sections('graphql', false, ['first' => $this->source(false), 'other' => $this->source(true)]);
        self::assertTrue($with->isPlacedFromSections($this->quote()));
        self::assertTrue($with->mayHaveValues($this->quote()));

        $without = $this->sections('graphql', false, ['other' => $this->source(false)]);
        self::assertFalse($without->isPlacedFromSections($this->quote()));
        self::assertFalse($without->mayHaveValues($this->quote()));

        self::assertFalse(
            $this->sections('graphql', false, ['wrong' => new \stdClass()])->isPlacedFromSections($this->quote()),
            'an object that is not a source is ignored'
        );
    }
}
