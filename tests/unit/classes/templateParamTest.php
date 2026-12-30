<?php

namespace Grav\Plugin;

/**
 * The `tmpl` parameter loads the media picker's file list, on the media page of a logged-in admin user.
 */
class TemplateParamTest extends \Codeception\TestCase\Test
{
    protected function _before()
    {
        if (!class_exists(\Grav\Common\Plugin::class)) {
            $this->markTestSkipped('Needs the Grav core classes');
        }

        require_once __DIR__ . '/../../../admin.php';
    }

    public function testMediaPickerListIsSelected()
    {
        $this->assertSame('media-list-content', $this->select('media', 'media-list-content'));
    }

    public function testOtherTemplatesAreNotSelected()
    {
        foreach (['pages', 'config', 'partials/tools-logs', 'partials\\tools-logs', '', false] as $template) {
            $this->assertSame('original', $this->select('media', $template), var_export($template, true));
        }
    }

    public function testOtherPagesDoNotSelectATemplate()
    {
        $this->assertSame('original', $this->select('dashboard', 'media-list-content'));
        $this->assertSame('original', $this->select(null, 'media-list-content', true, true, false));
    }

    public function testVisitorsDoNotSelectATemplate()
    {
        $this->assertSame('original', $this->select('media', 'media-list-content', false));
        $this->assertSame('original', $this->select('media', 'media-list-content', true, false));
    }

    private function select($view, $param, $access = true, $authorized = true, $active = true)
    {
        $page = new class {
            public $template = 'original';

            public function template($template)
            {
                $this->template = $template;
            }
        };
        $uri = new class($param) {
            private $param;

            public function __construct($param)
            {
                $this->param = $param;
            }

            public function param($name)
            {
                return $name === 'tmpl' ? $this->param : false;
            }
        };
        $user = new class($access, $authorized) {
            public $authorized;
            private $access;

            public function __construct($access, $authorized)
            {
                $this->access = $access;
                $this->authorized = $authorized;
            }

            public function authorize($action)
            {
                return $action === 'admin.login' && $this->access;
            }
        };

        $class = new \ReflectionClass(AdminPlugin::class);
        $plugin = $class->newInstanceWithoutConstructor();
        $values = ['active' => $active, 'template' => $view, 'uri' => $uri, 'admin' => (object)['user' => $user], 'grav' => ['page' => $page]];
        foreach ($values as $name => $value) {
            $property = $class->getProperty($name);
            $property->setAccessible(true);
            $property->setValue($plugin, $value);
        }

        $plugin->onPageInitialized();

        return $page->template;
    }
}
