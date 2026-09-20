using System.Windows;
using System.Windows.Controls;
using System.Windows.Controls.Primitives;
using System.Windows.Input;
using AnalysisPipelineStudio.ViewModels;

namespace AnalysisPipelineStudio.Views;

public partial class CanvasView : UserControl
{
    private bool _isPanning;
    private Point _panStartMouse;
    private double _panStartOffsetX, _panStartOffsetY;

    public CanvasView()
    {
        InitializeComponent();
    }

    /// <summary>Plain scroll wheel zooms (no modifier needed).</summary>
    private void OnCanvasPreviewMouseWheel(object sender, MouseWheelEventArgs e)
    {
        if (DataContext is not CanvasViewModel vm) return;
        vm.ZoomBy(e.Delta);
        e.Handled = true;
    }

    /// <summary>Middle-mouse-button-drag pans the viewport, same as Blender/CAD-style tools -- works from anywhere (including over a node) since it's a distinct button from the one that drags/selects nodes.</summary>
    private void OnCanvasPanStart(object sender, MouseButtonEventArgs e)
    {
        if (e.ChangedButton != MouseButton.Middle || sender is not ScrollViewer scrollViewer) return;
        _isPanning = true;
        _panStartMouse = e.GetPosition(scrollViewer);
        _panStartOffsetX = scrollViewer.HorizontalOffset;
        _panStartOffsetY = scrollViewer.VerticalOffset;
        scrollViewer.CaptureMouse();
        e.Handled = true;
    }

    private void OnCanvasPanMove(object sender, MouseEventArgs e)
    {
        if (!_isPanning || sender is not ScrollViewer scrollViewer) return;
        var current = e.GetPosition(scrollViewer);
        scrollViewer.ScrollToHorizontalOffset(_panStartOffsetX - (current.X - _panStartMouse.X));
        scrollViewer.ScrollToVerticalOffset(_panStartOffsetY - (current.Y - _panStartMouse.Y));
    }

    private void OnCanvasPanEnd(object sender, MouseButtonEventArgs e)
    {
        if (!_isPanning || e.ChangedButton != MouseButton.Middle || sender is not ScrollViewer scrollViewer) return;
        _isPanning = false;
        scrollViewer.ReleaseMouseCapture();
    }

    private void OnNodeDragDelta(object sender, DragDeltaEventArgs e)
    {
        if (sender is not Thumb { Tag: CanvasNodeViewModel node } || DataContext is not CanvasViewModel vm) return;
        vm.MoveNode(node, node.X + e.HorizontalChange, node.Y + e.VerticalChange);
    }

    private void OnNodeClicked(object sender, System.Windows.Input.MouseButtonEventArgs e)
    {
        if (sender is not FrameworkElement { DataContext: CanvasNodeViewModel node } || DataContext is not CanvasViewModel vm) return;
        vm.SelectNodeCommand.Execute(node);
    }

    private void OnNodeRightClicked(object sender, System.Windows.Input.MouseButtonEventArgs e)
    {
        if (sender is not FrameworkElement { DataContext: CanvasNodeViewModel node } || DataContext is not CanvasViewModel vm) return;
        var result = MessageBox.Show($"Remove '{node.DisplayName}' from this workflow?", "Remove node", MessageBoxButton.YesNo, MessageBoxImage.Warning);
        if (result == MessageBoxResult.Yes) vm.RemoveNodeCommand.Execute(node);
    }
}
