<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\OptionGroup;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OptionGroupDescriptionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('option_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('group_code')->unique();
            $table->string('group_name');
            $table->string('display_type');
            $table->text('help_text')->nullable();
            $table->text('remark_text')->nullable();
            foreach (['is_main_price_group', 'is_required', 'show_in_order_summary', 'is_active'] as $flag) $table->boolean($flag)->default(false);
            $table->timestamps();
        });
        (require database_path('migrations/2026_11_10_000100_add_description_to_option_groups_table.php'))->up();
        (require database_path('migrations/2026_11_23_000000_add_color_card_columns_to_option_groups_table.php'))->up();
        (require database_path('migrations/2026_12_10_000000_add_image_grid_show_name_to_option_groups_table.php'))->up();
        (require database_path('migrations/2026_12_14_000004_add_image_grid_layout_to_option_groups_table.php'))->up();
        $this->actingAs(new Admin(['email' => 'qa@example.test']), 'admin');
    }

    public function test_group_code_is_normalized_before_create_update_and_uniqueness_validation(): void
    {
        $data = ['group_code' => 'Number of Acrylic Pieces', 'group_name' => 'Acrylic pieces', 'display_type' => 'button'];
        $this->post(route('admin.option-groups.store'), $data)->assertRedirect(route('admin.option-groups.index'));
        $group = OptionGroup::sole();
        $this->assertSame('number_of_acrylic_pieces', $group->group_code);

        $data['group_code'] = 'NUMBER OF ACRYLIC PIECES';
        $this->post(route('admin.option-groups.store'), $data)->assertSessionHasErrors('group_code');
        $this->assertSame(1, OptionGroup::count());

        $data['group_code'] = 'Acrylic Pieces-2';
        $this->put(route('admin.option-groups.update', $group), $data)->assertRedirect(route('admin.option-groups.index'));
        $this->assertSame('acrylic_pieces-2', $group->refresh()->group_code);

        $group->update(['group_code' => 'Existing_Mixed_Case']);
        $data['group_code'] = 'Existing_Mixed_Case';
        $this->put(route('admin.option-groups.update', $group), $data)->assertRedirect(route('admin.option-groups.index'));
        $this->assertSame('Existing_Mixed_Case', $group->refresh()->group_code);
    }

    public function test_description_saves_safe_rich_text_and_can_be_updated_or_cleared(): void
    {
        $data = ['group_code' => 'qa', 'group_name' => 'QA Group', 'display_type' => 'button', 'description' => '<p><strong>Details</strong> <a href="https://example.com/guide">Guide</a> <a href="#option-group-help">More details</a></p><script>alert(1)</script>'];
        $this->post(route('admin.option-groups.store'), $data)->assertRedirect(route('admin.option-groups.index'));
        $group = OptionGroup::firstOrFail();
        $this->assertStringContainsString('<strong>Details</strong>', $group->description);
        $this->assertStringContainsString('href="https://example.com/guide"', $group->description);
        $this->assertStringContainsString('href="#option-group-help">More details</a>', $group->description);
        $this->assertStringNotContainsString('<script', $group->description);
        $this->get(route('admin.option-groups.edit', $group))->assertOk()->assertSee('name="description"', false)->assertSee('&lt;strong&gt;Details&lt;/strong&gt;', false);
        $data['description'] = '<p>Updated description</p>';
        $this->put(route('admin.option-groups.update', $group), $data)->assertRedirect();
        $this->assertSame('<p>Updated description</p>', $group->fresh()->description);
        $data['description'] = '';
        $this->put(route('admin.option-groups.update', $group), $data)->assertRedirect();
        $this->assertNull($group->fresh()->description);
    }

    public function test_image_grid_can_show_the_option_name_above_the_image_and_keep_the_price_below(): void
    {
        $data = ['group_code' => 'connector', 'group_name' => 'Connection parts', 'display_type' => 'image_grid'];
        $this->post(route('admin.option-groups.store'), $data)->assertRedirect(route('admin.option-groups.index'));
        $group = OptionGroup::sole();
        $this->assertFalse($group->image_grid_show_name);
        $this->assertSame('compact', $group->image_grid_layout);

        $updateUrl = route('admin.option-groups.update', $group);
        $this->put($updateUrl, $data + ['image_grid_show_name' => '1'])->assertRedirect(route('admin.option-groups.index'));
        $this->assertTrue($group->refresh()->image_grid_show_name);
        $this->get(route('admin.option-groups.edit', $group))->assertOk()->assertSee('Show name above image');

        $render = fn () => view('products.partials.admin-order-form', [
            'product' => new Product(['name' => 'Keyholder', 'slug' => 'keyholder']),
            'orderSteps' => [['name' => 'Options', 'groups' => [[
                'id' => $group->id, 'name' => $group->group_name, 'display_type' => $group->display_type,
                'image_grid_show_name' => $group->image_grid_show_name, 'is_required' => false, 'help_text' => null,
                'image_grid_layout' => $group->image_grid_layout,
                'options' => [['id' => 1, 'name' => 'Oリング', 'images' => ['ring.webp'], 'is_default' => true, 'detail' => null]],
            ]]]],
        ])->render();

        $this->assertMatchesRegularExpression('/<span class="configured-image-grid-name">Oリング<\/span>\s*<input[^>]+checked[^>]*>\s*<img[^>]+ring\.webp[^>]*>\s*<span class="configured-option-price"[^>]*>\+0円<\/span>/u', $render());

        $this->put($updateUrl, $data + ['image_grid_show_name' => '0'])->assertRedirect(route('admin.option-groups.index'));
        $this->assertFalse($group->refresh()->image_grid_show_name);
        $this->assertStringNotContainsString('class="configured-image-grid-name"', $render());

        $this->put($updateUrl, $data + ['image_grid_layout' => 'large'])->assertRedirect(route('admin.option-groups.index'));
        $this->assertSame('large', $group->refresh()->image_grid_layout);
        $this->get(route('admin.option-groups.edit', $group))->assertOk()->assertSee('Large cards (2 per row)');
        $html = $render();
        $this->assertStringContainsString('class="configured-image-grid configured-image-grid--large"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]+checked[^>]*>\s*<span class="configured-large-image-card">\s*<span class="configured-image-grid-name">Oリング<\/span>\s*<img[^>]+ring\.webp[^>]*>\s*<\/span>\s*<span class="configured-option-price"[^>]*>\+0円<\/span>/u', $html);

        $this->put($updateUrl, $data + ['image_grid_layout' => 'invalid'])->assertSessionHasErrors('image_grid_layout');
        $this->assertSame('large', $group->refresh()->image_grid_layout);
    }

    public function test_invalid_form_retains_description_for_correction(): void
    {
        $this->from(route('admin.option-groups.create'))->post(route('admin.option-groups.store'), [
            'group_code' => 'qa', 'display_type' => 'button', 'description' => '<p>Keep my draft</p>',
        ])->assertSessionHasErrors('group_name')->assertSessionHasInput('description', '<p>Keep my draft</p>');
        $this->assertSame(0, OptionGroup::count());
    }
}
