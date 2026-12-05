<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Hotel</th><th>City</th><th>Stars</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($hotels as $h): /** @var App\Modules\Hotel\Domain\Hotel $h */ ?>
            <tr>
                <td><a class="row-link" href="<?= e(route('hotels.show', ['slug' => $h->slug])) ?>"><?= e($h->name) ?></a></td>
                <td class="secondary"><?= e($h->city) ?></td>
                <td class="num"><?= $h->starRating ?></td>
                <td><span class="badge <?= $h->status->value === 'active' ? 'badge-ok' : ($h->status->value === 'pending' ? 'badge-warn' : 'badge-danger') ?>"><?= e($h->status->label()) ?></span></td>
                <td class="actions">
                    <form method="post" action="<?= e(route('admin.hotels.status', ['hotel' => $h->id])) ?>" style="display: inline"<?= $h->status->value === 'active' ? ' data-confirm="Suspend ' . e($h->name) . '? It disappears from search immediately."' : '' ?>>
                        <?= csrf_field() ?><?= method_field('PUT') ?>
                        <?php if ($h->status->value === 'active'): ?>
                            <input type="hidden" name="status" value="suspended"><button class="btn btn-danger btn-sm" type="submit">Suspend</button>
                        <?php else: ?>
                            <input type="hidden" name="status" value="active"><button class="btn btn-dark btn-sm" type="submit"><?= $h->status->value === 'pending' ? 'Approve' : 'Reactivate' ?></button>
                        <?php endif ?>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
