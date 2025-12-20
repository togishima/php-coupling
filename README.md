# php-coupling ⚖️

A tool to measure "Balanced Coupling" in PHP projects, inspired by [cargo-coupling](https://github.com/nwiizo/cargo-coupling).

This tool helps identify problematic structural patterns by combining **Coupling Strength**, **Domain Distance**, and **Change Volatility** into a single "Balance Score".

## 🚀 Key Features

- **AST-based Analysis**: Extracts deep dependencies (inheritance, type hints, instantiations, static calls) using `nikic/php-parser`.
- **Balanced Scoring**: Uses the formula: `Balance = Alignment * VolatilityImpact`, where Alignment penalizes strong coupling between distant domain components.
- **Time-Decay Volatility**: Integrates with Git to identify active hotspots. Recent changes are weighted more heavily than historical ones.
- **Legacy Ready**: Designed to handle large, existing codebases by highlighting where coupling is most dangerous *right now*.
- **Decoupled Architecture**: Built with a hexagonal-style approach to ensure the tool itself remains maintainable and testable.

## 🛠 Installation

### 1. For local development / running directly
Clone this repository and install dependencies:

```bash
git clone https://github.com/your-username/php-coupling.git
cd php-coupling
composer install
```

### 2. Including in your project (Development Only)
If you haven't published this to Packagist, you can include it via a `path` repository in your project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../path/to/php-coupling"
        }
    ],
    "require-dev": {
        "ogi/php-coupling": "*"
    }
}
```

Then run `composer update ogi/php-coupling`.

## 📊 Usage

Analyze your project's `src` directory (Fast In-Memory mode by default):

```bash
bin/php-coupling path/to/src
```

For massive projects (100k+ files), use **Disk mode** to save memory by persistng the index to a local SQLite file:

```bash
bin/php-coupling path/to/src --disk
```

### Parallel Analysis
By default, the tool uses **4 worker processes** to parse files in parallel. You can customize the worker count for maximum performance:

```bash
bin/php-coupling path/to/src --workers=8
```

### Understanding the Output

| Column | Meaning |
| :--- | :--- |
| **Dst** | **Distance**: How far apart classes are in the namespace hierarchy (0.0=Near, 1.0=Far). |
| **Str** | **Strength**: How tightly coupled they are (e.g., Inheritance is 1.0, Type hint is 0.25). |
| **Vol** | **Volatility**: How often the target file changes, weighted by recency (0.0=Stable, 1.0=Hot). |
| **Score** | **Balance Score**: Overall health of the coupling (0.0=Critical, 1.0=Healthy). |
| **Grade** | Normalized grade (A to F) based on the Balance Score. |

## 🧪 Testing

```bash
vendor/bin/phpunit
```

## 📜 License

MIT