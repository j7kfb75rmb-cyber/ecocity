@php
    use App\Enums\EventStatus;
    use App\Enums\RegistrationStatus;
    use App\Support\Dt;
    $attendanceOpen = in_array($event->status, [EventStatus::RegistrationClosed, EventStatus::Completed], true) && $event->starts_at->isPast();
@endphp
<h2>Управление мероприятием</h2>

<div class="card">
    <h3>Смена статуса</h3>
    @if (empty($transitions))
        <p>Из статуса «{{ $event->status->label() }}» допустимых переходов сейчас нет.</p>
    @else
        <form method="POST" action="{{ route('events.status', $event) }}" class="form">
            @csrf
            <div class="field">
                <label for="status">Новый статус</label>
                <select id="status" name="status" required @if ($errors->has('status')) aria-invalid="true" aria-describedby="status-error" @endif>
                    @foreach ($transitions as $t)
                        <option value="{{ $t->value }}" @selected(old('status') === $t->value)>{{ $t->label() }}</option>
                    @endforeach
                </select>
                @error('status') <p class="error" id="status-error">{{ $message }}</p> @enderror
            </div>
            <div class="field">
                <label for="comment">Комментарий (для отмены — причина, не менее 10 символов)</label>
                <textarea id="comment" name="comment" rows="3" maxlength="1000"
                          @if ($errors->has('comment')) aria-invalid="true" aria-describedby="comment-error" @endif>{{ old('comment') }}</textarea>
                @error('comment') <p class="error" id="comment-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn">Изменить статус</button>
        </form>
    @endif
</div>

@if ($event->status === EventStatus::Draft)
    <form method="POST" action="{{ route('events.destroy', $event) }}" class="inline-form">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-danger">Удалить мероприятие</button>
    </form>
@endif

<h3>Все регистрации</h3>
@forelse ($allRegistrations as $reg)
    @if ($loop->first)
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Размер</th><th scope="col">Состав</th><th scope="col">Действие</th></tr></thead>
            <tbody>
    @endif
            <tr>
                <td><a href="{{ route('teams.show', $reg->team_id) }}">{{ $reg->team->name }}</a></td>
                <td>{{ $reg->status->label() }}@if ($reg->cancel_reason)<br><small>{{ $reg->cancel_reason }}</small>@endif</td>
                <td>{{ $reg->team_size }}</td>
                <td>{{ $reg->members->pluck('user.name')->join(', ') ?: '—' }}</td>
                <td>
                    @if ($reg->status->isActive() && ! $event->status->isFinal())
                        <form method="POST" action="{{ route('registrations.exclude', $reg) }}" class="inline-form">
                            @csrf
                            <label class="sr-only" for="reason-{{ $reg->id }}">Причина исключения</label>
                            <input type="text" id="reason-{{ $reg->id }}" name="reason" placeholder="Причина (от 10 символов)" maxlength="1000">
                            <button type="submit" class="btn btn-danger btn-small">Исключить</button>
                        </form>
                    @else
                        —
                    @endif
                </td>
            </tr>
    @if ($loop->last)
            </tbody></table></div>
    @endif
@empty
    <p class="empty">Регистраций нет.</p>
@endforelse

<h3>Присутствие</h3>
@if (! $attendanceOpen)
    <p class="empty">Отметить присутствие можно после начала мероприятия, когда регистрация закрыта или мероприятие завершено.</p>
@else
    @php $confirmedRegs = $allRegistrations->where('status', RegistrationStatus::Confirmed); @endphp
    @if ($confirmedRegs->isEmpty())
        <p class="empty">Нет подтверждённых регистраций.</p>
    @else
        <form method="POST" action="{{ route('events.attendance', $event) }}">
            @csrf @method('PUT')
            <div class="table-wrap"><table>
                <thead><tr><th scope="col">Команда</th><th scope="col">Участник</th><th scope="col">Присутствие</th></tr></thead>
                <tbody>
                @foreach ($confirmedRegs as $reg)
                    @foreach ($reg->members as $m)
                        <tr>
                            <td>{{ $reg->team->name }}</td>
                            <td><label for="att-{{ $m->id }}">{{ $m->user->name }}</label></td>
                            <td>
                                <select id="att-{{ $m->id }}" name="attendance[{{ $m->id }}]">
                                    <option value="" @selected($m->attended === null)>Не отмечено</option>
                                    <option value="1" @selected($m->attended === true)>Присутствовал</option>
                                    <option value="0" @selected($m->attended === false)>Отсутствовал</option>
                                </select>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table></div>
            <p><button type="submit" class="btn">Сохранить отметки</button></p>
        </form>
    @endif
@endif

<h3>История статусов</h3>
<div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Когда</th><th scope="col">Кто</th><th scope="col">Было</th><th scope="col">Стало</th><th scope="col">Комментарий</th></tr></thead>
        <tbody>
        @foreach ($history as $h)
            <tr>
                <td>{{ Dt::show($h->created_at) }}</td>
                <td>{{ $h->changer?->name ?? 'Система' }}</td>
                <td>{{ $h->from_status?->label() ?? '—' }}</td>
                <td>{{ $h->to_status->label() }}</td>
                <td>{{ $h->comment ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>