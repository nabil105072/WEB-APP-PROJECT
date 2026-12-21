(() => {
  const form = document.getElementById('dashboardFilters');
  const message = document.getElementById('dashboardMessage');
  const categorySelect = document.getElementById('categoryId');
  const submitButton = form.querySelector('button[type="submit"]');
  const currencyFormatter = new Intl.NumberFormat('en-MY', {
    style: 'currency',
    currency: 'MYR'
  });

  const chartColors = [
    '#14533C',
    '#D92662',
    '#C25934',
    '#D99A24',
    '#537B68',
    '#8C5D79'
  ];

  function setMessage(text, isError = false) {
    message.textContent = text;
    message.classList.toggle('is-error', isError);
  }

  function updateEmptyState(id, hasData) {
    document.getElementById(id).hidden = hasData;
  }

  function updateSummary(summary) {
    document.getElementById('totalSales').textContent =
      currencyFormatter.format(summary.total_sales);
    document.getElementById('transactionCount').textContent =
      Number(summary.transactions).toLocaleString();
    document.getElementById('memberCount').textContent =
      Number(summary.members).toLocaleString();
    document.getElementById('productCount').textContent =
      Number(summary.products).toLocaleString();
    document.getElementById('lowStockCount').textContent =
      Number(summary.low_stock_products).toLocaleString();
  }

  function updateCategories(categories) {
    const selectedCategory = categorySelect.value;
    categorySelect.replaceChildren(new Option('All categories', 'all'));

    categories.forEach((category) => {
      categorySelect.add(new Option(category.name, String(category.id)));
    });

    if ([...categorySelect.options].some((option) => option.value === selectedCategory)) {
      categorySelect.value = selectedCategory;
    }
  }

  function makeChart(canvasId, type, horizontal = false) {
    const valueAxis = horizontal ? 'x' : 'y';

    return new Chart(document.getElementById(canvasId), {
      type,
      data: {
        labels: [],
        datasets: [{
          data: [],
          backgroundColor: type === 'line' ? chartColors[0] : chartColors,
          borderColor: type === 'line' ? chartColors[0] : '#fff',
          borderWidth: 1,
          fill: type === 'line',
          tension: 0.25
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: horizontal ? 'y' : 'x',
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (context) => currencyFormatter.format(context.raw)
            }
          }
        },
        scales: type === 'doughnut' ? {} : {
          [valueAxis]: {
            beginAtZero: true,
            ticks: {
              callback: (value) => currencyFormatter.format(value)
            }
          }
        }
      }
    });
  }

  if (!window.Chart) {
    setMessage('The chart library did not load. Check the connection and reload.', true);
    return;
  }

  const charts = {
    sales: makeChart('salesChart', 'line'),
    categories: makeChart('categoryChart', 'bar'),
    products: makeChart('productChart', 'bar', true)
  };

  function updateChart(chart, rows, emptyStateId) {
    const hasData = rows.length > 0;
    chart.data.labels = rows.map((row) => row.label);
    chart.data.datasets[0].data = rows.map((row) => row.sales);
    chart.data.datasets[0].backgroundColor =
      chart.config.type === 'line' ? chartColors[0] : chartColors;
    chart.data.datasets[0].borderColor =
      chart.config.type === 'line' ? chartColors[0] : '#fff';
    chart.update();
    updateEmptyState(emptyStateId, hasData);
  }

  async function loadDashboard(event) {
    if (event) {
      event.preventDefault();
    }

    const query = new URLSearchParams(new FormData(form));
    submitButton.disabled = true;
    setMessage('Loading dashboard data...');

    try {
      const response = await fetch(`dashboard_data.php?${query.toString()}`, {
        headers: { Accept: 'application/json' }
      });
      const result = await response.json();

      if (!response.ok || result.status !== 'success') {
        throw new Error(result.message || 'Dashboard data could not be loaded.');
      }

      updateSummary(result.summary);
      updateCategories(result.categories);
      updateChart(charts.sales, result.charts.sales_over_time, 'salesEmpty');
      updateChart(charts.categories, result.charts.sales_by_category, 'categoryEmpty');
      updateChart(charts.products, result.charts.top_products, 'productEmpty');
      setMessage('Dashboard updated.');
    } catch (error) {
      setMessage(error.message || 'Dashboard data could not be loaded.', true);
    } finally {
      submitButton.disabled = false;
    }
  }

  form.addEventListener('submit', loadDashboard);
  loadDashboard();
})();
