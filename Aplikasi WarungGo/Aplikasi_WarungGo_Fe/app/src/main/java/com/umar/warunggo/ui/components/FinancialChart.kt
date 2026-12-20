package com.umar.warunggo.ui.components

import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.PathEffect
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.umar.warunggo.data.model.ChartDataPoint
import com.umar.warunggo.data.model.ChartType
import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.util.Locale
import kotlin.math.abs

private val CHART_HEIGHT = 190.dp
private val Y_AXIS_WIDTH = 68.dp
private const val Y_TICK_COUNT = 4

/**
 * Financial Chart Component
 * Displays revenue, expense, or profit data with day labels on the horizontal
 * axis and rupiah amounts on the vertical axis.
 */
@Composable
fun FinancialChart(
    data: List<ChartDataPoint>,
    selectedType: ChartType,
    modifier: Modifier = Modifier,
    onTypeSelected: ((ChartType) -> Unit)? = null
) {
    Card(
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surface
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(16.dp)
        ) {
            Text(
                text = "Grafik Keuangan",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.SemiBold
            )

            if (onTypeSelected != null) {
                Spacer(modifier = Modifier.height(12.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    MetricChip(
                        label = "Pendapatan",
                        selected = selectedType == ChartType.REVENUE,
                        modifier = Modifier.weight(1f),
                        onClick = { onTypeSelected(ChartType.REVENUE) }
                    )
                    MetricChip(
                        label = "Pengeluaran",
                        selected = selectedType == ChartType.EXPENSE,
                        modifier = Modifier.weight(1f),
                        onClick = { onTypeSelected(ChartType.EXPENSE) }
                    )
                    MetricChip(
                        label = "Laba",
                        selected = selectedType == ChartType.PROFIT,
                        modifier = Modifier.weight(1f),
                        onClick = { onTypeSelected(ChartType.PROFIT) }
                    )
                }
            }

            Spacer(modifier = Modifier.height(16.dp))

            if (data.isEmpty()) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(CHART_HEIGHT),
                    contentAlignment = Alignment.Center
                ) {
                    Text(
                        text = "Tidak ada data",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.5f)
                    )
                }
            } else {
                val values = data.map { point ->
                    when (selectedType) {
                        ChartType.REVENUE -> point.revenue
                        ChartType.EXPENSE -> point.expense
                        ChartType.PROFIT -> point.profit
                    }
                }
                val total = values.sum()

                Text(
                    text = "${selectedType.totalLabel()}: ${formatRupiah(total)}",
                    style = MaterialTheme.typography.bodyMedium,
                    fontWeight = FontWeight.SemiBold,
                    color = MaterialTheme.colorScheme.onSurface
                )

                Spacer(modifier = Modifier.height(12.dp))

                AxisChart(
                    values = values,
                    selectedType = selectedType
                )

                Spacer(modifier = Modifier.height(8.dp))

                XAxisLabels(labels = data.map { it.label })
            }
        }
    }
}

/**
 * Chart area: rupiah axis on the left, plotted line on the right.
 */
@Composable
private fun AxisChart(
    values: List<Double>,
    selectedType: ChartType
) {
    val primaryColor = MaterialTheme.colorScheme.primary
    val errorColor = MaterialTheme.colorScheme.error
    val tertiaryColor = MaterialTheme.colorScheme.tertiary
    val gridColor = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.12f)
    val labelColor = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)

    val chartColor = when (selectedType) {
        ChartType.REVENUE -> primaryColor
        ChartType.EXPENSE -> errorColor
        ChartType.PROFIT -> tertiaryColor
    }

    // Rounded axis maximum so the tick labels stay on nice numbers.
    val maxValue = values.maxOrNull() ?: 0.0
    val axisMax = niceAxisMax(maxValue)
    val ticks = remember(axisMax) {
        List(Y_TICK_COUNT + 1) { index ->
            axisMax * (Y_TICK_COUNT - index) / Y_TICK_COUNT
        }
    }

    Row(modifier = Modifier.fillMaxWidth()) {
        Column(
            modifier = Modifier
                .width(Y_AXIS_WIDTH)
                .height(CHART_HEIGHT),
            verticalArrangement = Arrangement.SpaceBetween,
            horizontalAlignment = Alignment.End
        ) {
            ticks.forEach { tick ->
                Text(
                    text = formatCompactRupiah(tick),
                    style = MaterialTheme.typography.labelSmall.copy(fontSize = 10.sp),
                    color = labelColor,
                    maxLines = 1
                )
            }
        }

        Spacer(modifier = Modifier.width(8.dp))

        Canvas(
            modifier = Modifier
                .weight(1f)
                .height(CHART_HEIGHT)
        ) {
            val width = size.width
            val height = size.height
            val count = values.size
            val xStep = width / count

            // Horizontal grid + rupiah references
            ticks.forEachIndexed { index, tick ->
                val ratio = if (axisMax == 0.0) 0f else (tick / axisMax).toFloat()
                val y = height - (ratio * height)
                drawLine(
                    color = gridColor,
                    start = Offset(0f, y),
                    end = Offset(width, y),
                    strokeWidth = 1f,
                    pathEffect = if (index == ticks.lastIndex) null
                    else PathEffect.dashPathEffect(floatArrayOf(6f, 8f))
                )
            }

            // Points sit at the center of each day column
            val points = values.mapIndexed { index, value ->
                val ratio = if (axisMax == 0.0) 0f else (value / axisMax).toFloat()
                Offset(
                    x = xStep * index + xStep / 2f,
                    y = height - (ratio * height)
                )
            }

            if (count == 1) {
                val point = points.first()
                drawCircle(color = chartColor, radius = 6f, center = point)
                drawCircle(color = Color.White, radius = 3f, center = point)
                return@Canvas
            }

            // Soft area under the line
            val areaPath = Path().apply {
                moveTo(points.first().x, height)
                points.forEach { lineTo(it.x, it.y) }
                lineTo(points.last().x, height)
                close()
            }
            drawPath(
                path = areaPath,
                brush = Brush.verticalGradient(
                    colors = listOf(
                        chartColor.copy(alpha = 0.28f),
                        chartColor.copy(alpha = 0.02f)
                    )
                )
            )

            // Line
            val linePath = Path().apply {
                moveTo(points.first().x, points.first().y)
                points.drop(1).forEach { lineTo(it.x, it.y) }
            }
            drawPath(
                path = linePath,
                color = chartColor,
                style = Stroke(width = 3f)
            )

            // Dots
            points.forEach { point ->
                drawCircle(color = chartColor, radius = 5f, center = point)
                drawCircle(color = Color.White, radius = 2.5f, center = point)
            }
        }
    }
}

/**
 * Day labels under the chart, aligned with each plotted point.
 */
@Composable
private fun XAxisLabels(labels: List<String>) {
    val labelColor = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.65f)
    val step = remember(labels.size) {
        if (labels.size <= 7) 1 else (labels.size + 6) / 7
    }
    val dayLabels = remember(labels) { labels.map { shortDayLabel(it) } }

    Row(
        modifier = Modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Spacer(modifier = Modifier.width(Y_AXIS_WIDTH + 8.dp))

        Row(modifier = Modifier.weight(1f)) {
            dayLabels.forEachIndexed { index, label ->
                Text(
                    text = if (index % step == 0 || index == dayLabels.lastIndex) label else "",
                    style = MaterialTheme.typography.labelSmall.copy(fontSize = 10.sp),
                    color = labelColor,
                    textAlign = TextAlign.Center,
                    maxLines = 1,
                    modifier = Modifier.weight(1f)
                )
            }
        }
    }
}

/**
 * Segmented metric button (Pendapatan / Pengeluaran / Laba).
 */
@Composable
private fun MetricChip(
    label: String,
    selected: Boolean,
    modifier: Modifier = Modifier,
    onClick: () -> Unit
) {
    Surface(
        modifier = modifier
            .height(36.dp)
            .clip(RoundedCornerShape(10.dp))
            .clickable(onClick = onClick),
        shape = RoundedCornerShape(10.dp),
        color = if (selected) MaterialTheme.colorScheme.primary
        else MaterialTheme.colorScheme.surfaceVariant
    ) {
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(horizontal = 4.dp),
            contentAlignment = Alignment.Center
        ) {
            Text(
                text = label,
                style = MaterialTheme.typography.labelMedium,
                fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                color = if (selected) MaterialTheme.colorScheme.onPrimary
                else MaterialTheme.colorScheme.onSurfaceVariant,
                maxLines = 1,
                textAlign = TextAlign.Center
            )
        }
    }
}

private fun ChartType.totalLabel(): String = when (this) {
    ChartType.REVENUE -> "Total pendapatan"
    ChartType.EXPENSE -> "Total pengeluaran"
    ChartType.PROFIT -> "Total laba"
}

/**
 * Rupiah value used by the KPI cards and total caption.
 */
internal fun formatRupiah(value: Double): String {
    val rounded = value.toLong()
    val digits = abs(rounded).toString()
    val grouped = buildString {
        digits.forEachIndexed { index, char ->
            if (index > 0 && (digits.length - index) % 3 == 0) append('.')
            append(char)
        }
    }
    return (if (rounded < 0) "-Rp " else "Rp ") + grouped
}

/**
 * Short rupiah notation for the vertical axis (e.g. Rp 1,2 jt / Rp 250 rb).
 */
private fun formatCompactRupiah(value: Double): String {
    val absolute = abs(value)
    return when {
        absolute >= 1_000_000 -> "Rp " + trimDecimal(value / 1_000_000) + " jt"
        absolute >= 1_000 -> "Rp " + trimDecimal(value / 1_000) + " rb"
        else -> "Rp " + value.toLong()
    }
}

private fun trimDecimal(value: Double): String {
    val text = String.format(Locale.US, "%.1f", value)
    return text.removeSuffix(".0")
}

/**
 * Rounds the axis maximum up to 1/2/5 x 10^n so tick labels stay readable.
 */
private fun niceAxisMax(value: Double): Double {
    if (value <= 0.0) return 0.0
    val exponent = kotlin.math.floor(kotlin.math.log10(value))
    val magnitude = Math.pow(10.0, exponent)
    val normalized = value / magnitude
    val niceNormalized = when {
        normalized <= 1.0 -> 1.0
        normalized <= 2.0 -> 2.0
        normalized <= 5.0 -> 5.0
        else -> 10.0
    }
    return niceNormalized * magnitude
}

private val DAY_NAMES = arrayOf("Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min")
private val SHORT_DATE = DateTimeFormatter.ofPattern("d/M", Locale("id", "ID"))

/**
 * "2026-12-03" -> "Rab" for short ranges, "3/12" for longer ranges.
 */
private fun shortDayLabel(raw: String): String {
    return try {
        val date = LocalDate.parse(raw)
        DAY_NAMES[date.dayOfWeek.value - 1]
    } catch (e: Exception) {
        try {
            SHORT_DATE.format(LocalDate.parse(raw))
        } catch (e2: Exception) {
            raw
        }
    }
}
