<?php
/**
 * Plain-PHP test (no Magento bootstrap) for "Fall back to the default text"
 * (megventure_faq/display/fallback_to_default): before 1.1.4 the setting had
 * no effect, both branches of ProductFaq passed the same store id and the
 * collection always fell back to store 0.
 *
 * Run: php tests/FallbackTest.php
 */
declare(strict_types=1);

namespace Magento\Framework\App\Config {
    interface ScopeConfigInterface
    {
        public function getValue($path, $scopeType = 'default', $scopeCode = null);

        public function isSetFlag($path, $scopeType = 'default', $scopeCode = null);
    }
}

namespace Magento\Store\Model {
    class ScopeInterface
    {
        public const SCOPE_STORE = 'store';
    }

    interface StoreManagerInterface
    {
        public function hasSingleStore();

        public function getStore($storeId = null);

        public function getWebsite($websiteId = null);
    }
}

namespace Magento\Framework\Model\ResourceModel\Db\Collection {
    /** Records the SQL pieces the collection builds. */
    abstract class AbstractCollection
    {
        public array $joins = [];
        public array $wheres = [];
        private array $flags = [];

        public function __construct()
        {
            $this->_construct();
        }

        protected function _construct(): void
        {
        }

        protected function _init($model, $resource): void
        {
        }

        public function getTable(string $name): string
        {
            return $name;
        }

        public function getFlag(string $flag)
        {
            return $this->flags[$flag] ?? null;
        }

        public function setFlag(string $flag, $value = null)
        {
            $this->flags[$flag] = $value;

            return $this;
        }

        public function addFieldToFilter($field, $condition = null)
        {
            return $this;
        }

        public function getSelect(): object
        {
            $self = $this;

            return new class ($self) {
                public function __construct(private $c)
                {
                }

                public function joinLeft($name, $cond, $cols = [])
                {
                    $this->c->joins[] = [array_keys($name)[0], $cond, array_map('strval', $cols)];

                    return $this;
                }

                public function where($cond)
                {
                    $this->c->wheres[] = $cond;

                    return $this;
                }

                public function order($spec)
                {
                    return $this;
                }
            };
        }
    }
}

namespace Megventure\Faq\Model\ResourceModel {
    class Entry
    {
        public const VALUE_TABLE = 'megventure_faq_value';
    }
}

namespace {
    class Zend_Db_Expr
    {
        public function __construct(private string $expr)
        {
        }

        public function __toString(): string
        {
            return $this->expr;
        }
    }

    $fail = 0;
    function ok(bool $cond, string $label): void
    {
        global $fail;
        if ($cond) {
            echo "  ok   $label\n";
        } else {
            echo "  FAIL $label\n";
            $fail++;
        }
    }

    $root = dirname(__DIR__);
    require $root . '/Model/Config.php';
    require $root . '/Model/ResourceModel/Entry/Collection.php';

    use Megventure\Faq\Model\Config;
    use Megventure\Faq\Model\ResourceModel\Entry\Collection;

    $scope = new class implements \Magento\Framework\App\Config\ScopeConfigInterface {
        public array $values = [];

        public function getValue($path, $scopeType = 'default', $scopeCode = null)
        {
            return $this->values[$path . '@' . $scopeCode] ?? null;
        }

        public function isSetFlag($path, $scopeType = 'default', $scopeCode = null)
        {
            return !empty($this->values[$path . '@' . $scopeCode]);
        }
    };
    $obj = static fn (array $data) => new class ($data) {
        public function __construct(private array $d)
        {
        }

        public function __call($m, $a)
        {
            return $this->d[$m] ?? null;
        }
    };
    // Website 1: default store view 1 (en), store view 2 (de). Website 2: default store view 3.
    $stores = [1 => 1, 2 => 1, 3 => 2];
    $defaults = [1 => 1, 2 => 3];
    $manager = new class ($stores, $defaults, $obj) implements \Magento\Store\Model\StoreManagerInterface {
        public bool $single = false;

        public function __construct(private array $stores, private array $defaults, private $obj)
        {
        }

        public function hasSingleStore()
        {
            return $this->single;
        }

        public function getStore($storeId = null)
        {
            return ($this->obj)(['getWebsiteId' => $this->stores[$storeId], 'getId' => $storeId]);
        }

        public function getWebsite($websiteId = null)
        {
            $default = ($this->obj)(['getId' => $this->defaults[$websiteId]]);

            return ($this->obj)(['getDefaultStore' => $default]);
        }
    };
    $config = new Config($scope, $manager);
    $path = 'megventure_faq/display/fallback_to_default';

    echo "1) Config::useDefaultText()\n";
    $scope->values = [$path . '@2' => 1];
    ok($config->useDefaultText(2) === true, 'fallback on: a translated store view falls back to the default text');
    $scope->values = [];
    ok($config->useDefaultText(2) === false, 'fallback off: a non-default store view shows only its own text');
    ok($config->useDefaultText(1) === true, "fallback off: the website's default store view still shows the default text");
    ok($config->useDefaultText(3) === true, 'fallback off: the default store view of a second website too');
    $manager->single = true;
    ok($config->useDefaultText(2) === true, 'fallback off but a single store view: the default text is its own');
    $manager->single = false;

    echo "\n2) Collection::addStoreText()\n";
    $c = new Collection();
    $c->addStoreText(2)->addHasTextFilter();
    ok(count($c->joins) === 2 && str_contains($c->joins[1][2]['question'], 'COALESCE'), 'default (fallback): store row + default row, COALESCE');
    ok(str_contains($c->wheres[0], 'COALESCE(store_value.question, default_value.question)'), 'has-text filter on the coalesced question');

    $c = new Collection();
    $c->addStoreText(2, true);
    ok(count($c->joins) === 2, 'explicit fallback: same as before 1.1.4');

    $c = new Collection();
    $c->addStoreText(2, false)->addHasTextFilter();
    ok(count($c->joins) === 1 && $c->joins[0][0] === 'store_value', 'no fallback: only the store view row is joined');
    ok(str_contains($c->joins[0][1], 'store_value.store_id = 2'), 'no fallback: joined for the store view asked for');
    ok($c->joins[0][2] === ['question' => 'store_value.question', 'answer' => 'store_value.answer'], 'no fallback: text comes from the store view row only');
    ok(
        $c->wheres === ["store_value.question IS NOT NULL AND store_value.question != ''"],
        'no fallback: entries without a question in this store view are dropped'
    );
    ok(!str_contains(implode(' ', $c->wheres), 'default_value'), 'no fallback: store 0 is never read');

    $c = new Collection();
    $c->addStoreText(2, false)->addStoreText(2, true);
    ok(count($c->joins) === 1, 'the join is added once');

    echo "\n3) the entry list passes the decision on (1.2.0: both blocks read Model/EntryList)\n";
    $list = (string) file_get_contents($root . '/Model/EntryList.php');
    ok(
        substr_count($list, 'addStoreText($storeId, $this->config->useDefaultText($storeId))') === 2,
        'Model/EntryList.php passes useDefaultText() for the product page and the FAQ page'
    );
    foreach (['Block/ProductFaq.php' => 'forProduct(', 'Block/FaqPage.php' => 'faqPageGroups('] as $file => $call) {
        $src = (string) file_get_contents($root . '/' . $file);
        ok(str_contains($src, '$this->entryList->' . $call), $file . ' reads its entries from EntryList');
    }
    $product = (string) file_get_contents($root . '/Block/ProductFaq.php');
    ok(!str_contains($product, '? $storeId : $storeId'), 'the no-op ternary is gone');

    echo "\n" . ($fail === 0 ? "OK - all passed\n" : "$fail test(s) FAILED\n");
    exit($fail === 0 ? 0 : 1);
}
