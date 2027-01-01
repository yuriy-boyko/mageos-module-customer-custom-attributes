<?php
/**
 * Copyright (c) Yuriy Boyko <info@yuriy-boyko.com>
 * Licensed under the Open Software License version 3.0
 */
declare(strict_types=1);

namespace MageOS\CustomerCustomAttributes\Test\Magento\Model\Checkout;

use MageOS\CustomerCustomAttributes\Model\Checkout\CustomerCheckoutAttributes;
use MageOS\CustomerCustomAttributes\Model\CustomerAttributeProvider;
use MageOS\CustomerCustomAttributes\Model\Dependency\VisibilityService;
use MageOS\CustomerCustomAttributes\Model\OptionLabels;
use MageOS\CustomerCustomAttributes\Model\ResourceModel\QuoteValueStorage;
use MageOS\CustomerCustomAttributes\Service\AdminOnlyAccess;
use MageOS\CustomerCustomAttributes\Service\CheckoutPositions;
use MageOS\CustomerCustomAttributes\Service\EmailTypes;
use MageOS\CustomerCustomAttributes\Service\ValidateRulesBuilder;
use MageOS\CustomerCustomAttributes\Service\ValueNormalizer;
use MageOS\CustomerCustomAttributes\Service\ValueValidator;
use MageOS\CustomerCustomAttributes\ViewModel\FormAttributes;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Attribute;
use Magento\Customer\Model\AttributeMetadataDataProvider;
use Magento\Customer\Model\ResourceModel\Form\Attribute\Collection;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

/**
 * "Customer Cannot Change This Value" on an attribute of the checkout form: no field is printed for it, so it must not be asked for,
 * checked or accepted either.
 */
class CustomerCheckoutAttributesTest extends TestCase
{
    private const PUBLIC = [ValidateRulesBuilder::CHECKOUT_POSITION_KEY => CheckoutPositions::PAYMENT_ABOVE];
    private const INTERNAL = self::PUBLIC + [ValidateRulesBuilder::ADMIN_ONLY_KEY => 1];
    private const PUBLIC_ID = 11;
    private const INTERNAL_ID = 12;

    /** @var array<int,string|null>|null what was stored on the quote, by attribute id */
    private ?array $stored = null;

    /**
     * @param array<int,string> $onQuote values already on the quote, by attribute id
     */
    private function attributes(bool $required, array $onQuote = []): CustomerCheckoutAttributes
    {
        $attributes = [
            'size' => $this->attribute(self::PUBLIC_ID, 'size', false, self::PUBLIC),
            'erp_id' => $this->attribute(self::INTERNAL_ID, 'erp_id', $required, self::INTERNAL),
        ];
        $provider = $this->createStub(CustomerAttributeProvider::class);
        $provider->method('getUserDefined')->willReturn($attributes);
        $collection = $this->createStub(Collection::class);
        $collection->method('getItems')->willReturn(array_values($attributes));
        $metadata = $this->createStub(AttributeMetadataDataProvider::class);
        $metadata->method('loadAttributesCollection')->willReturn($collection);
        $storage = $this->createStub(QuoteValueStorage::class);
        $storage->method('load')->willReturn($onQuote);
        $storage->method('save')->willReturnCallback(function (int $quoteId, array $values): void {
            $this->stored = $values;
        });
        $visibility = $this->createStub(VisibilityService::class);
        $visibility->method('getVisibleCodes')->willReturnArgument(1);
        $visibility->method('dropHidden')->willReturnArgument(1);
        $labels = $this->createStub(OptionLabels::class);
        $labels->method('forAttribute')->willReturn([]);

        return new CustomerCheckoutAttributes(
            $this->createStub(FormAttributes::class),
            $provider,
            $metadata,
            $storage,
            new ValueNormalizer(),
            new ValidateRulesBuilder(new EmailTypes(), new CheckoutPositions()),
            $visibility,
            new ValueValidator(),
            $labels,
            $this->createStub(CustomerRepositoryInterface::class),
            new CheckoutPositions(),
            new AdminOnlyAccess()
        );
    }

    /**
     * @param array<string,mixed> $rules
     */
    private function attribute(int $id, string $code, bool $required, array $rules): Attribute
    {
        $attribute = (new \ReflectionClass(Attribute::class))->newInstanceWithoutConstructor();
        $attribute->setData([
            'attribute_id' => $id,
            'attribute_code' => $code,
            'frontend_input' => 'text',
            'store_label' => $code,
            'is_visible' => 1,
            'is_required' => (int) $required,
            'validate_rules' => $rules,
        ]);
        return $attribute;
    }

    private function quote(): Quote
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(5);
        $quote->method('isVirtual')->willReturn(false);
        return $quote;
    }

    public function testAnAdminOnlyAttributeIsNotPartOfTheCheckout(): void
    {
        $checkout = $this->attributes(false);

        self::assertSame(['size'], $checkout->getCodes());
        self::assertSame(['size'], $checkout->getCodesForPosition(CheckoutPositions::PAYMENT_ABOVE));
        self::assertArrayNotHasKey('erp_id', $checkout->getSettings());
    }

    public function testARequiredAdminOnlyAttributeDoesNotBlockTheOrder(): void
    {
        self::assertSame([], $this->attributes(true)->validate($this->quote()));
    }

    public function testAValueSentForAnAdminOnlyAttributeIsNotStored(): void
    {
        $this->attributes(false)->saveValues($this->quote(), ['size' => 'L', 'erp_id' => 'forged']);

        self::assertSame([self::PUBLIC_ID => 'L'], $this->stored);
    }

    public function testAnAdminOnlyValueAlreadyOnTheCartDoesNotReachTheOrder(): void
    {
        $checkout = $this->attributes(false, [self::PUBLIC_ID => 'L', self::INTERNAL_ID => 'forged']);

        self::assertSame(['size' => 'L'], $checkout->getOrderValues($this->quote()));
    }
}
