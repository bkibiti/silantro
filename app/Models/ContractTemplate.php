<?php

namespace App\Models;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Database\Eloquent\Model;

/**
 * Wording of one contract PDF, edited on the Masters > Contract Templates page.
 * Placeholders such as {tenant_name} are filled in when the PDF is made.
 */
class ContractTemplate extends Model
{
    /**
     * key => [name, title, cleaning per month, water per month]
     * The original wording is in the contracts.pdf_{key} view.
     */
    public const DEFAULTS = [
        'frame' => ['Frame contract', 'MKATABA WA UPANGISHAJI WA FRAME YA BIASHARA', 0, 0],
        'house' => ['House contract', 'MKATABA WA UPANGISHAJI NYUMBA', 5000, 10000],
    ];

    /** Placeholder => [what it is, length of the blank line printed when it is not known] */
    public const PLACEHOLDERS = [
        'tenant_name' => ['Tenant name', 50],
        'tenant_phone' => ['Tenant phone', 20],
        'house_name' => ['House / frame name', 20],
        'contract_number' => ['Contract number', 10],
        'day' => ['Start day', 8],
        'month' => ['Start month', 10],
        'year' => ['Start year', 6],
        'start_date' => ['Start date', 25],
        'end_date' => ['Paid until', 28],
        'months' => ['Months paid', 6],
        'monthly_rent' => ['Monthly rent', 20],
        'amount_paid' => ['First payment', 21],
        'rent_total' => ['Rent total', 24],
        'cleaning_rate' => ['Cleaning per month', 10],
        'cleaning_total' => ['Cleaning total', 14],
        'water_rate' => ['Water per month', 10],
        'water_total' => ['Water total', 15],
        'total_paid' => ['Rent + cleaning + water', 21],
        'landlord_signature' => ['Landlord signature', 38],
    ];

    /** Tags kept in the body; everything else (scripts, images, links...) is removed on save. */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'span', 'div', 'h1', 'h2', 'h3', 'h4',
        'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'td', 'th',
    ];

    /** Tags removed together with what is inside them. */
    private const DROPPED_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'head', 'title'];

    /** Classes styled in contracts._pdf_styles. */
    private const ALLOWED_CLASSES = ['contract-number', 'heading', 'signature', 'label'];

    private const ALLOWED_STYLES = '/^(text-align:\s*(left|right|center|justify)|text-decoration:\s*underline|padding-left:\s*\d{1,3}px|list-style-type:\s*[a-z-]+)$/i';

    protected $table = 'contract_templates';

    protected $fillable = ['key', 'title', 'body', 'cleaning_per_month', 'water_per_month', 'updated_by'];

    protected function casts(): array
    {
        return [
            'cleaning_per_month' => 'integer',
            'water_per_month' => 'integer',
        ];
    }

    public function name(): string
    {
        return self::DEFAULTS[$this->key][0] ?? $this->key;
    }

    /**
     * The original wording and rates of a template.
     *
     * @return array{title: string, body: string, cleaning_per_month: int, water_per_month: int}
     */
    public static function original(string $key): array
    {
        [, $title, $cleaning, $water] = self::DEFAULTS[$key];

        return [
            'title' => $title,
            'body' => trim(view('contracts.pdf_'.$key)->render()),
            'cleaning_per_month' => $cleaning,
            'water_per_month' => $water,
        ];
    }

    /** The template for a key, created with the original wording if it is missing. */
    public static function for(string $key): self
    {
        return static::where('key', $key)->first() ?? static::create(['key' => $key, ...self::original($key)]);
    }

    /**
     * The body as HTML for this contract, with its placeholders filled in. What is not known yet
     * is printed as a blank line to fill in by hand.
     */
    public function render(Contract $contract, ?Payment $firstPayment): string
    {
        $pairs = [];
        foreach ($this->values($contract, $firstPayment) as $name => $value) {
            $pairs['{'.$name.'}'] = filled($value) ? e($value) : str_repeat('_', self::PLACEHOLDERS[$name][1]);
        }

        // The one placeholder that is a picture instead of text.
        if (is_file($signature = self::signaturePath())) {
            $pairs['{landlord_signature}'] = '<img class="landlord-signature" src="'.e($signature).'" alt="">';
        }

        return strtr($this->body, $pairs);
    }

    /** The landlord's signature. Kept outside public/ so it has no web address of its own. */
    public static function signaturePath(): string
    {
        return resource_path('images/landlord-signature.png');
    }

    /**
     * Placeholder values for a contract. The term and amounts come from the first payment made
     * under it, i.e. what was paid on signing, so later payments don't change them. Payments only
     * record rent, so cleaning and water are the monthly rates for the same number of months.
     *
     * @return array<string, string|null>
     */
    private function values(Contract $contract, ?Payment $firstPayment): array
    {
        $months = $firstPayment?->months_covered;
        $startDate = $contract->start_date->copy()->locale('sw');
        $rent = (float) $contract->monthly_rent;

        $rentTotal = $months === null ? null : min((float) $firstPayment->amount, $rent * $months);
        $cleaningTotal = $months === null ? null : $this->cleaning_per_month * $months;
        $waterTotal = $months === null ? null : $this->water_per_month * $months;
        $amount = fn (int|float|null $value): ?string => $value === null ? null : formatAmount($value);

        return [
            'tenant_name' => $contract->tenant?->name,
            'tenant_phone' => $contract->tenant?->phone,
            'house_name' => $contract->house?->name,
            'contract_number' => $contract->contractNumber(),
            'day' => $startDate->format('j'),
            'month' => $startDate->translatedFormat('F'),
            'year' => $startDate->format('Y'),
            'start_date' => $startDate->translatedFormat('j F Y'),
            'end_date' => $months === null ? null : $startDate->copy()->addMonths($months)->translatedFormat('j F Y'),
            'months' => $months === null ? null : (string) $months,
            'monthly_rent' => $amount($rent),
            'amount_paid' => $amount($firstPayment === null ? null : (float) $firstPayment->amount),
            'rent_total' => $amount($rentTotal),
            'cleaning_rate' => $amount($this->cleaning_per_month),
            'cleaning_total' => $amount($cleaningTotal),
            'water_rate' => $amount($this->water_per_month),
            'water_total' => $amount($waterTotal),
            'total_paid' => $amount($months === null ? null : $rentTotal + $cleaningTotal + $waterTotal),
            'landlord_signature' => null,
        ];
    }

    /**
     * Placeholders in the text that would not be filled in: misspelt ones, and ones broken up by
     * formatting (e.g. only half of it bold).
     *
     * @return array<int, string>
     */
    public static function unknownPlaceholders(string $html): array
    {
        preg_match_all('/\{([^{}]*)\}/', strip_tags($html), $matches);

        return collect($matches[1])
            ->reject(fn (string $name) => isset(self::PLACEHOLDERS[$name]) && str_contains($html, '{'.$name.'}'))
            ->map(fn (string $name) => '{'.$name.'}')
            ->unique()
            ->values()
            ->all();
    }

    /** Keeps only the simple formatting a contract needs, so nothing unsafe reaches the PDF maker. */
    public static function cleanBody(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);
        if ($body === null) {
            return '';
        }

        self::cleanChildren($body);

        return trim(implode('', array_map(
            fn (DOMNode $node) => $document->saveHTML($node),
            iterator_to_array($body->childNodes)
        )));
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $node instanceof DOMElement || in_array($node->nodeName, self::DROPPED_TAGS, true)) {
                $parent->removeChild($node);

                continue;
            }

            self::cleanChildren($node);

            if (in_array($node->nodeName, self::ALLOWED_TAGS, true)) {
                self::cleanAttributes($node);

                continue;
            }

            while ($node->firstChild) {
                $parent->insertBefore($node->firstChild, $node);
            }
            $parent->removeChild($node);
        }
    }

    private static function cleanAttributes(DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $value = match ($attribute->nodeName) {
                'class' => implode(' ', array_intersect(preg_split('/\s+/', $attribute->nodeValue), self::ALLOWED_CLASSES)),
                'style' => implode('; ', array_filter(
                    array_map('trim', explode(';', $attribute->nodeValue)),
                    fn (string $rule) => preg_match(self::ALLOWED_STYLES, $rule) === 1
                )),
                'type' => preg_match('/^[1aAiI]$/', $attribute->nodeValue) ? $attribute->nodeValue : '',
                'start', 'colspan', 'rowspan' => preg_match('/^\d{1,3}$/', $attribute->nodeValue) ? $attribute->nodeValue : '',
                default => '',
            };

            if ($value === '') {
                $element->removeAttribute($attribute->nodeName);
            } else {
                $element->setAttribute($attribute->nodeName, $value);
            }
        }
    }
}
