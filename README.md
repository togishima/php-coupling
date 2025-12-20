# php-coupling ⚖️

A tool to measure "Balanced Coupling" in PHP projects, inspired by [cargo-coupling](https://github.com/nwiizo/cargo-coupling).

This tool helps identify problematic structural patterns by combining **Coupling Strength**, **Domain Distance**, and **Change Volatility** into a single "Balance Score".

## 🚀 Key Features

- **High-Performance Parallel Engine**: Utilizes multi-core processing to parse thousands of files in seconds using a worker pool architecture.
- **Scalable to 100k+ Files**: Optional SQLite-backed persistence layer allows analysis of massive codebases with minimal memory footprint.
- **Balanced Scoring**: Uses the formula: `Balance = Alignment * VolatilityImpact`, where Alignment penalizes strong coupling between distant domain components.
- **Grouped Component Reporting**: Automatically categorizes analysis results by top-level namespaces (e.g., Domain, Application, Infrastructure), providing a clear architectural overview.
- **Time-Decay Volatility**: Integrates with Git to identify active hotspots. Recent changes are weighted more heavily than historical ones.
- **Clean Architecture**: Built following Clean Architecture principles (Domain, Application, Infrastructure, Presentation) to ensure maximum maintainability.

## 🛠 Installation

### 1. For local development / running directly
Clone this repository and install dependencies:

```bash
git clone https://github.com/togishima/php-coupling.git
cd php-coupling
composer install
```

## 📊 Usage

Analyze your project's `src` directory (Fast In-Memory mode by default):

```bash
bin/php-coupling path/to/src
```

### Advanced Options

| Flag | Description |
| :--- | :--- |
| `--disk` | Use SQLite Disk Repository (persistent mode) for massive projects (100k+ files). |
| `--workers=N` | Customize the number of worker processes (default: 4). |
| `--short` | Enable intelligent namespace abbreviation (P\I\ClassName) for compact reporting. |
| `--format=markdown` | Output report in Markdown format (ideal for PR comments). |
| `--threshold=N` | Set minimum Overall Balance Score (0.0-1.0). Fails CI if below this. |
| `--fail-on-critical` | Exit with error code if any Critical Issues (D/F) are found. |

## 🤖 CI Integration

You can use `php-coupling` in your CI/CD pipelines to enforce architectural standards:

```bash
# Fail if overall score is below 0.8 OR if any D/F grades exist
bin/php-coupling src --threshold=0.8 --fail-on-critical
```

### Understanding the Output

Results are grouped by **Component** (top-level package).

| Column | Meaning |
| :--- | :--- |
| **Dst** | **Distance**: How far apart classes are in the namespace hierarchy (0.0=Near, 1.0=Far). |
| **Str** | **Strength**: How tightly coupled they are (e.g., Inheritance is 1.0, Type hint is 0.0). |
| **Vol** | **Volatility**: How often the target file changes, weighted by recency (0.0=Stable, 1.0=Hot). |
| **Score** | **Balance Score**: Overall health of the coupling (0.0=Critical, 1.0=Healthy). |
| **Grade** | Normalized grade (**A to F**) based on the Balance Score. |

## 🏗 Architecture

The project follows Clean Architecture:
- **Domain**: Core entities and scoring logic.
- **Application**: Use cases, collectors, and parallel orchestration.
- **Infrastructure**: Persistence (SQLite), Git integration, and AST parsing.
- **Presentation**: CLI report formatting and interaction.

## 🧪 Testing

```bash
vendor/bin/phpunit
```

## 📜 License

MIT