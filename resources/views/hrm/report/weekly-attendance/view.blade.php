<div class="col-sm-12" data-scroll="overflow-x" data-layout="report">
    <div id="rpt_dtl" class="table-responsive display" cellspacing="0" width="100%">
        @if(!empty($attendanceRecords))
        <style>
            #attendance .hours {
                white-space: nowrap;
                font-variant-numeric: tabular-nums;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            #attendance .hours-short { background: #ffe2e2; color: #971b1b; }
            #attendance .hours-over { background: #d8f5e3; color: #126437; }
            #attendance .holiday {
                color: #971b1b;
                white-space: normal;
                overflow-wrap: anywhere;
                text-transform: none;
                max-width: 14em;
            }
        </style>
        <p>Hours worked (HH:MM) · Red = below target · Green = above target · No highlight = on target or not assessed</p>
        <table id="attendance" class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th rowspan="2">{{ __('Employee Name') }}</th>
                    <th rowspan="2">{{ __('Position') }}</th>
                    <th colspan="7" class="text-center">
                        {{ $startDate->format('d M Y') }} -
                        {{ $endDate->format('d M Y') }}
                    </th>
                    <th rowspan="2">{{ __('Total Attendance') }}</th>
                    <th rowspan="2">{{ __('Total Hours') }}</th>
                    <th rowspan="2">{{ __('Weekly Target') }}</th>
                    <th rowspan="2">{{ __('Weekly Difference') }}</th>
                </tr>
                <tr>
                    @foreach($datesInWeek as $date)
                    <th scope="col">
                        @php $columnDate = \Carbon\Carbon::parse($date); @endphp
                        {{ $columnDate->format('D') }}
                        <div class="text-nowrap">{{ $columnDate->format('d M') }}</div>
                        @if($holidays->has($date))
                        <div class="holiday">
                            <strong>Holiday</strong>
                            @foreach($holidays[$date] as $title)
                            <div>{{ $title }}</div>
                            @endforeach
                        </div>
                        @endif
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($attendanceRecords as $record)
                <tr>
                    <td>{{ $record['employee']->name }}</td>
                    <td>{{ $record['employee']->position }}</td>
                    @foreach($datesInWeek as $date)
                    @php $daily = $record['attendance'][$date]; @endphp
                    <td>
                        <div>
                            <strong>In:</strong> {{ $daily['checkIn'] }}
                        </div>
                        <div>
                            <strong>Out:</strong> {{ $daily['checkOut'] }}
                        </div>
                        <div @class(['hours', 'hours-short' => $daily['comparison'] === -1, 'hours-over' => $daily['comparison'] === 1])>
                            <strong>Hours:</strong> {{ $daily['workHours'] }}
                        </div>
                        @if($daily['target'])
                        <small class="text-nowrap">Target: {{ $daily['target'] }}</small>
                        @endif
                    </td>
                    @endforeach
                    <td class="text-center">{{ $record['totalAttendance'] }}</td>
                    <td class="text-center"><strong>{{ $record['weeklyHours'] }}</strong></td>
                    <td class="text-center"><strong>{{ $record['weeklyTarget'] ?? '-' }}</strong></td>
                    <td @class([
                        'text-center hours',
                        'hours-short' => $record['difference'] < 0,
                        'hours-over' => $record['difference'] > 0,
                    ])>
                        <strong>{{ $record['differenceHours'] }}</strong>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <div class="alert alert-danger" role="alert">
            {{ $belowTarget ? 'No employees below the weekly target for this selection.' : 'No Data for this Week' }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif
    </div>
</div>
